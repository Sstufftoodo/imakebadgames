<?php

namespace App\Http\Controllers\Auth;

use App\Events\Frontend\UserRegistered;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProvider;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class SocialLoginController extends Controller
{
    /**
     * Redirects the user to the specified URL or the default home route.
     *
     * This function checks if the "redirectTo" parameter is present in the request and returns its value if true.
     * Otherwise, it returns the default home route.
     *
     * @return string The URL or route to redirect to.
     */
    public function redirectTo()
    {
        $redirectTo = request()->redirectTo;

        if ($redirectTo) {
            return $redirectTo;
        }

        return redirect()->route('home');
    }

    /**
     * Redirects the user to the specified provider for authentication.
     *
     * @param  string  $provider  The name of the provider to redirect to.
     * @return \Illuminate\Http\RedirectResponse The redirect response.
     */
    public function redirectToProvider($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handles the callback from the provider.
     *
     * @param  string  $provider  The provider name.
     * @return \Illuminate\Http\RedirectResponse The redirect response.
     * @return RedirectResponse The redirect response.
     *
     * @throws Exception If an error occurs during the process.
     */
    public function handleProviderCallback($provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();

            $authUser = $this->findOrCreateUser($socialUser, $provider);

            // If the helper returned a redirect response (e.g. missing email), forward it
            if ($authUser instanceof \Illuminate\Http\RedirectResponse) {
                return $authUser;
            }

            if ($authUser instanceof User) {
                Auth::login($authUser, true);
            } else {
                return redirect()->route('home');
            }
        } catch (Exception $e) {
            return redirect('/');
        }

        return redirect()->intended(route('home', absolute: false));
    }

    /**
     * Splits a name into first and last name.
     *
     * @param  string  $name  The name to be split.
     * @return array An array containing the first name and last name.
     */
    public function split_name($name)
    {
        $name = trim($name);

        $last_name = strpos($name, ' ') === false ? '' : preg_replace('#.*\s([\w-]*)$#', '$1', $name);
        $first_name = trim(preg_replace('#'.$last_name.'#', '', $name));

        return [$first_name, $last_name];
    }

    /**
     * Finds or creates a user based on the social user and provider.
     *
     * @param  object  $socialUser  The social user object.
     * @param  string  $provider  The provider name.
     * @return object The created or existing user object.
     */
    private function findOrCreateUser($socialUser, $provider)
    {
        // Return existing user if provider linkage found
        if ($authUser = UserProvider::where('provider_id', $socialUser->getId())->first()) {
            $user = $authUser->user;

            // Ensure the user has a username and last_ip set (mirror Register behavior)
            if (empty($user->username)) {
                $username = intval(config('app.initial_username')) + $user->id;
                $user->username = strval($username);
                $user->last_ip = optional(request())->getClientIp();
                $user->save();
            }

            return $user;
        }

        // If user exists by email, link provider and return user
        $email = $socialUser->getEmail();
        if ($email && $authUser = User::where('email', $email)->first()) {
            UserProvider::create([
                'user_id' => $authUser->id,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
                'provider' => $provider,
            ]);

            // If existing user is missing a username (created earlier without social flow), set one
            if (empty($authUser->username)) {
                $username = intval(config('app.initial_username')) + $authUser->id;
                $authUser->username = strval($username);
                $authUser->last_ip = optional(request())->getClientIp();
                $authUser->save();
            }

            return $authUser;
        }

        // If no email provided, we cannot create an account safely
        if (empty($email)) {
            Log::error('Social Login does not have email!');

            flash('Email address is required!')->error()->important();

            return redirect()->route('home');
        }

        // Create a new user with required fields only (avoid columns that may not exist)
        $name = $socialUser->getName() ?: $email;

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::random(24)),
        ]);

        // Assign a default username and record last IP (mirror Register.php logic)
        try {
            $username = intval(config('app.initial_username')) + $user->id;
            $user->username = strval($username);
            $user->last_ip = optional(request())->getClientIp();
            $user->save();
        } catch (Exception $e) {
            Log::warning('Could not assign username/last_ip for social user: ' . $e->getMessage());
        }

        // Try to attach avatar to media collection if available
        try {
            if ($socialUser->getAvatar()) {
                $user->addMediaFromUrl($socialUser->getAvatar())->toMediaCollection('users');
            }
        } catch (Exception $e) {
            Log::warning('Could not add social avatar: ' . $e->getMessage());
        }

        // Fire registration event (signature may vary across app)
        try {
            event(new UserRegistered($user));
        } catch (Exception $e) {
            Log::warning('UserRegistered event failed: ' . $e->getMessage());
        }

        // Create provider linkage
        UserProvider::create([
            'user_id' => $user->id,
            'provider_id' => $socialUser->getId(),
            'avatar' => $socialUser->getAvatar(),
            'provider' => $provider,
        ]);

        return $user;
    }
}
