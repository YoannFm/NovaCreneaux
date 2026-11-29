<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Rules\AllowedEmailDomain;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    private const CLOSED = 'Les inscriptions sont fermées.';

    /** Inscriptions fermees : la page renvoie vers la connexion plutot que d'afficher un formulaire refuse a l'envoi. */
    public function create(): View|RedirectResponse
    {
        if (! $this->isOpen()) {
            return redirect()->route('login')->with('error', self::CLOSED);
        }

        return view('auth.register', [
            'terms' => setting('registration_terms', ''),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->isOpen(), 403, self::CLOSED);

        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class, new AllowedEmailDomain],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'classe'   => User::classeRules(),
        ];

        // Terms acceptance
        if (!empty(strip_tags(setting('registration_terms', '')))) {
            $rules['terms_accepted'] = ['accepted'];
        }

        $request->validate($rules);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'classe'   => $request->classe,
            'role_id'  => Role::defaultUser()?->id,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('home'));
    }

    private function isOpen(): bool
    {
        return setting('registration_open', '0') === '1';
    }
}
