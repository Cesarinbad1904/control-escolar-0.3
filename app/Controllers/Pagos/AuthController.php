<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\EscuelaModel;
use App\Models\UsuarioPagoModel;

class AuthController extends BaseController
{
    public function login()
    {
        $session = session();

        if ($session->get('pagos_logged_in') && $session->get('rol') === 'pagos') {
            return redirect()->to(base_url('pagos/dashboard'));
        }

        $escuelaModel = new EscuelaModel();
        $escuela      = $escuelaModel->first();

        return view('pagos/login', [
            'titulo'  => 'Acceso a Control de Pagos',
            'escuela' => $escuela,
        ]);
    }


    public function autenticar()
    {
        $session = session();

        $rules = [
            'usuario'  => 'required|min_length[3]|max_length[50]',
            'password' => 'required|min_length[4]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Por favor ingresa tu usuario y contraseña.');
        }

        $usuarioInput  = trim((string) $this->request->getPost('usuario'));
        $passwordInput = (string) $this->request->getPost('password');

        $usuarioModel = new UsuarioPagoModel();
        $user         = $usuarioModel->where('usuario', $usuarioInput)->first();

        if (!$user || !password_verify($passwordInput, $user->password)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Usuario o contraseña incorrectos.');
        }

        if ($user->activo !== 'SI') {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Tu cuenta está desactivada. Contacta al administrador.');
        }

        $session->regenerate();

        $session->set([
            'id_usuario_pago' => $user->id_usuario_pago,
            'pagos_nombre'    => $user->nombre,
            'pagos_cargo'     => $user->cargo,
            'pagos_usuario'   => $user->usuario,
            'rol'             => 'pagos',
            'pagos_logged_in' => true,
        ]);

        return redirect()->to(base_url('pagos/dashboard'))
                         ->with('success', 'Bienvenido(a), ' . $user->nombre);
    }
    

    public function logout()
    {
        $session = session();

        $session->remove([
            'id_usuario_pago',
            'pagos_nombre',
            'pagos_cargo',
            'pagos_usuario',
            'rol',
            'pagos_logged_in',
        ]);

        return redirect()->to(base_url('pagos/login'))
                         ->with('success', 'Sesión cerrada correctamente.');
    }
}