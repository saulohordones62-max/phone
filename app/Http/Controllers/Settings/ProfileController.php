<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'username' => $request->user()->username,
            'role' => $request->user()->role,
        ]);
    }

    public function createRecoveryCode(Request $request): Response|RedirectResponse
    {
        if ($request->user()->recovery_code_hash) {
            return to_route('profile.edit');
        }

        $code = Str::upper(Str::random(16));
        $request->session()->put('pending_recovery_code_hash', Hash::make($code));

        return Inertia::render('settings/recovery-code', [
            'code' => $code,
            'email' => $request->user()->email,
        ]);
    }

    public function storeRecoveryCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'current_password' => ['required', 'string'],
            'recovery_code_confirmation' => ['required', 'string', 'size:16', 'alpha_num:ascii'],
        ]);
        $pendingHash = $request->session()->get('pending_recovery_code_hash');
        $user = $request->user();

        if (! is_string($pendingHash)
            || ! Hash::check($validated['recovery_code_confirmation'], $pendingHash)
            || Str::lower($validated['email']) !== Str::lower($user->email)
            || ! Hash::check($validated['current_password'], $user->password)
            || $user->recovery_code_hash) {
            return back()->withErrors([
                'recovery_code_confirmation' => 'Confirme seu e-mail, senha e o código exibido para continuar.',
            ]);
        }

        $user->forceFill(['recovery_code_hash' => $pendingHash])->save();
        $request->session()->forget('pending_recovery_code_hash');
        $this->recordProfileEvent($request, 'recovery_code_configured');

        return to_route('profile.edit')->with('status', 'Código de recuperação configurado. Guarde-o em local seguro.');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();
        $this->recordProfileEvent($request, 'profile_updated');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    public function uploadAvatar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
        ]);
        $file = $validated['avatar'];
        $imageInfo = @getimagesize($file->getRealPath());

        if (! $imageInfo || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return back()->withErrors(['avatar' => 'Envie uma imagem JPEG, PNG ou WebP válida.']);
        }

        [$width, $height] = $imageInfo;
        if ($width > 8000 || $height > 8000 || $width * $height > 32000000) {
            return back()->withErrors(['avatar' => 'A imagem possui dimensões muito grandes.']);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            return back()->withErrors(['avatar' => 'Não foi possível processar esta imagem.']);
        }

        $size = min($width, $height);
        $destination = imagecreatetruecolor(192, 192);
        imagecopyresampled(
            $destination,
            $source,
            0,
            0,
            intdiv($width - $size, 2),
            intdiv($height - $size, 2),
            192,
            192,
            $size,
            $size,
        );
        ob_start();
        imagejpeg($destination, null, 88);
        $jpeg = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($destination);

        $user = $request->user();
        $oldPath = $user->avatar_path;
        $newPath = 'avatars/'.$user->getKey().'/'.Str::uuid().'.jpg';
        if (! Storage::disk('public')->put($newPath, $jpeg)) {
            return back()->withErrors(['avatar' => 'Não foi possível salvar a nova foto. A foto atual foi mantida.']);
        }
        try {
            $user->forceFill(['avatar_path' => $newPath])->save();
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            report($exception);

            return back()->withErrors(['avatar' => 'NÃ£o foi possÃ­vel atualizar a foto. A foto atual foi mantida.']);
        }
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
            Storage::disk('local')->delete($oldPath);
        }
        $this->recordProfileEvent($request, 'avatar_updated');

        return to_route('profile.edit')->with('status', 'Foto de perfil atualizada.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            Storage::disk('local')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
            $this->recordProfileEvent($request, 'avatar_removed');
        }

        return to_route('profile.edit')->with('status', 'Foto de perfil removida.');
    }

    public function avatar(Request $request): StreamedResponse
    {
        abort_unless($request->user()->avatar_path, 404);

        $disk = Storage::disk('public')->exists($request->user()->avatar_path) ? 'public' : 'local';

        return Storage::disk($disk)->response($request->user()->avatar_path, 'avatar.jpg', [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function recordProfileEvent(Request $request, string $action): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->getKey(),
            'team_id' => $request->user()->current_team_id,
            'action' => $action,
            'module' => 'profile',
            'details' => json_encode(['ip' => $request->ip()], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
