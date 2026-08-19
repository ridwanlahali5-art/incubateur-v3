<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class AuthController extends Controller
{
    // Inscription (visiteur par défaut)
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6',
        ]);

        $result = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            return ['user' => $user, 'token' => $user->createToken('api-token')->plainTextToken];
        });

        return response()->json($result, 201);
    }

    // Connexion
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    // Déconnexion
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return response()->json([
                'message' => "La déconnexion nécessite une authentification par jeton d'API.",
            ], 400);
        }

        $token->delete();

        return response()->json(['message' => 'Déconnecté avec succès.']);
    }

    // Utilisateur connecté
    public function user(Request $request)
    {
        return response()->json($request->user());
    }

    // Devenir porteur de projet
    public function becomeCreator(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'creator') {
            return response()->json(['message' => 'Vous êtes déjà porteur de projet.'], 422);
        }
        $user->fill(['role' => 'creator'])->saveOrFail();

        return response()->json(['message' => 'Vous êtes maintenant porteur de projet.', 'user' => $user]);
    }

    // Mise à jour du profil
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|string|min:6|confirmed',
        ]);

        $data = array_intersect_key($validated, array_flip(['name', 'email']));
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->fill($data)->saveOrFail();

        return response()->json(['user' => $user, 'message' => 'Profil mis à jour avec succès.']);
    }

    // Suppression de compte
    public function deleteAccount(Request $request)
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();

            if (! $user->delete()) {
                throw new RuntimeException('La suppression du compte a échoué.');
            }
        });

        return response()->json(['message' => 'Compte supprimé avec succès.']);
    }
}
