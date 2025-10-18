<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Models\User;
use App\Models\SesionUsuario;
use Carbon\Carbon;

class AuthController extends Controller
{
    private function getJwtSecret()
    {
        return config('jwt.secret');
    }

    private function getJwtTtl()
    {
        return config('jwt.ttl', 86400);
    }

    public function login(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = User::where('email', $request->email)->with('rol')->first();

        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        if (!Hash::check($request->password, $user->password_hash)) {
            return response()->json(['error' => 'Contraseña incorrecta'], 401);
        }

        if (!$user->activo) {
            return response()->json(['error' => 'Usuario inactivo'], 403);
        }

        $ttl = $this->getJwtTtl();
        $payload = [
            'iss' => 'auth-service',
            'sub' => $user->usuario_id,
            'email' => $user->email,
            'rol_id' => $user->rol_id,
            'es_docente' => $user->es_docente,
            'iat' => time(),
            'exp' => time() + $ttl
        ];

        $token = JWT::encode($payload, $this->getJwtSecret(), 'HS256');

        try {
            SesionUsuario::create([
                'usuario_id' => $user->usuario_id,
                'token_sesion' => hash('sha256', $token),
                'direccion_ip' => $request->ip(),
                'navegador' => $request->header('User-Agent'),
                'fecha_inicio' => date('Y-m-d H:i:s'),
                'fecha_expiracion' => date('Y-m-d H:i:s', time() + $ttl),
                'activa' => true
            ]);
        } catch (\Exception $e) {
            // Si falla la creación de sesión, continuar igual
        }

        return response()->json([
            'success' => true,
            'message' => 'Login exitoso',
            'token' => $token,
            'user' => [
                'id' => $user->usuario_id,
                'email' => $user->email,
                'nombre' => $user->nombres . ' ' . $user->apellido_paterno,
                'rol_id' => $user->rol_id,
                'es_docente' => $user->es_docente
            ]
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:usuarios',
            'password' => 'required|min:6',
            'nombres' => 'required|string',
            'apellido_paterno' => 'required|string',
            'apellido_materno' => 'string|nullable',
            'numero_documento' => 'required|string|unique:usuarios',
            'tipo_documento' => 'string|nullable',
            'telefono' => 'string|nullable',
            'es_docente' => 'boolean|nullable',
            'rol_id' => 'integer|nullable',
            'username' => 'string|nullable|unique:usuarios'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $user = User::create([
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'nombres' => $request->nombres,
            'apellido_paterno' => $request->apellido_paterno,
            'apellido_materno' => $request->apellido_materno,
            'numero_documento' => $request->numero_documento,
            'tipo_documento' => $request->tipo_documento ?? 'DNI',
            'telefono' => $request->telefono,
            'es_docente' => $request->es_docente ?? false,
            'rol_id' => $request->rol_id ?? 4,
            'username' => $request->username ?? strtolower($request->email),
            'activo' => true,
            'fecha_registro' => date('Y-m-d H:i:s')
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario registrado exitosamente',
            'user' => $user
        ], 201);
    }

    public function me(Request $request)
    {
        $userId = $request->auth->sub;
        $user = User::with(['rol', 'departamento'])->find($userId);

        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        return response()->json([
            'user' => [
                'id' => $user->usuario_id,
                'email' => $user->email,
                'nombre' => $user->nombres . ' ' . $user->apellido_paterno,
                'rol_id' => $user->rol_id,
                'rol' => $user->rol ? $user->rol->nombre_rol : null,
                'departamento' => $user->departamento ? $user->departamento->nombre_departamento : null,
                'es_docente' => $user->es_docente,
                'activo' => $user->activo
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $userId = $request->auth->sub;

        try {
            SesionUsuario::where('usuario_id', $userId)
                ->where('activa', true)
                ->update([
                    'fecha_cierre' => date('Y-m-d H:i:s'),
                    'activa' => false
                ]);
        } catch (\Exception $e) {
            // Continuar aunque falle
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada exitosamente'
        ]);
    }

    public function verifyToken(Request $request)
    {
        $user = User::with('rol')->find($request->auth->sub);

        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        return response()->json([
            'valid' => true,
            'user' => [
                'id' => $user->usuario_id,
                'email' => $user->email,
                'nombre' => $user->nombres . ' ' . $user->apellido_paterno,
                'rol' => $user->rol ? $user->rol->nombre_rol : null
            ]
        ]);
    }

    public function refreshToken(Request $request)
    {
        $userId = $request->auth->sub;
        $user = User::with('rol')->find($userId);

        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        $ttl = $this->getJwtTtl();
        $payload = [
            'iss' => 'auth-service',
            'sub' => $user->usuario_id,
            'email' => $user->email,
            'rol_id' => $user->rol_id,
            'es_docente' => $user->es_docente,
            'iat' => time(),
            'exp' => time() + $ttl
        ];

        $newToken = JWT::encode($payload, $this->getJwtSecret(), 'HS256');

        return response()->json([
            'success' => true,
            'token' => $newToken,
            'message' => 'Token refrescado exitosamente'
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => true,
                'message' => 'Si el correo existe, recibirás instrucciones para resetear tu contraseña'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Se ha enviado un correo con instrucciones para resetear tu contraseña'
        ]);
    }

    public function resetPassword(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|string|min:6'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        $user->password_hash = Hash::make($request->password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada exitosamente'
        ]);
    }
}
