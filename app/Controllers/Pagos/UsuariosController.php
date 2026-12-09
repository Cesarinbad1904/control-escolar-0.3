<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\EscuelaModel;
use App\Models\UsuarioPagoModel;

class UsuariosController extends BaseController
{
    public function index()
    {
        $usuarioModel = new UsuarioPagoModel();
        $escuelaModel = new EscuelaModel();

        $usuarios = $usuarioModel->orderBy('activo', 'DESC')
                                 ->orderBy('id_usuario_pago', 'ASC')
                                 ->get()
                                 ->getResult();

        return view('pagos/usuarios/index', [
            'titulo'   => 'Usuarios del Módulo de Pagos',
            'escuela'  => $escuelaModel->first(),
            'usuarios' => $usuarios,
        ]);
    }


    public function guardar()
    {
        $rules = [
            'nombre'   => 'required|min_length[3]|max_length[100]',
            'cargo'    => 'required|min_length[2]|max_length[60]',
            'usuario'  => 'required|min_length[3]|max_length[50]|is_unique[usuarios_pagos.usuario]',
            'password' => 'required|min_length[6]|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Revisa los datos del usuario (el nombre de usuario debe ser único y la contraseña de al menos 6 caracteres).');
        }

        $usuarioModel = new UsuarioPagoModel();

        $usuarioModel->insert([
            'nombre'   => mb_strtoupper(trim((string) $this->request->getPost('nombre')), 'UTF-8'),
            'cargo'    => mb_strtoupper(trim((string) $this->request->getPost('cargo')), 'UTF-8'),
            'usuario'  => trim((string) $this->request->getPost('usuario')),
            'password' => (string) $this->request->getPost('password'),
            'activo'   => 'SI',
        ]);

        return redirect()->to(base_url('pagos/usuarios'))
                         ->with('success', 'Usuario de pagos creado correctamente.');
    }



    public function actualizar($id = null)
    {
        $idUsuario = (int) $id;
        if ($idUsuario <= 0) {
            return redirect()->to(base_url('pagos/usuarios'))->with('error', 'Usuario no válido.');
        }

        $usuarioModel = new UsuarioPagoModel();
        $usuario      = $usuarioModel->find($idUsuario);
        if (!$usuario) {
            return redirect()->to(base_url('pagos/usuarios'))->with('error', 'El usuario no existe.');
        }

        $rules = [
            'nombre'   => 'required|min_length[3]|max_length[100]',
            'cargo'    => 'required|min_length[2]|max_length[60]',
            'usuario'  => "required|min_length[3]|max_length[50]|is_unique[usuarios_pagos.usuario,id_usuario_pago,{$idUsuario}]",
            'password' => 'permit_empty|min_length[6]|max_length[100]',
            'activo'   => 'required|in_list[SI,NO]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Verifica los datos ingresados al editar el usuario.');
        }

        $activo = (string) $this->request->getPost('activo');
        $actualEnSesion = (int) session()->get('id_usuario_pago');

        if ($actualEnSesion === $idUsuario && $activo !== 'SI') {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'No puedes desactivar tu propia cuenta mientras tienes sesión iniciada.');
        }

        $datos = [
            'nombre'  => mb_strtoupper(trim((string) $this->request->getPost('nombre')), 'UTF-8'),
            'cargo'   => mb_strtoupper(trim((string) $this->request->getPost('cargo')), 'UTF-8'),
            'usuario' => trim((string) $this->request->getPost('usuario')),
            'activo'  => $activo,
        ];

        $nuevaPassword = (string) $this->request->getPost('password');
        if ($nuevaPassword !== '') {
            $datos['password'] = $nuevaPassword;
        }

        $usuarioModel->update($idUsuario, $datos);

        if ($actualEnSesion === $idUsuario) {
            session()->set([
                'pagos_nombre'  => $datos['nombre'],
                'pagos_cargo'   => $datos['cargo'],
                'pagos_usuario' => $datos['usuario'],
            ]);
        }

        return redirect()->to(base_url('pagos/usuarios'))
                         ->with('success', 'Datos del usuario actualizados.');
    }
    

    public function cambiarEstado($id = null)
    {
        $idUsuario = (int) $id;
        if ($idUsuario <= 0) {
            return redirect()->to(base_url('pagos/usuarios'))->with('error', 'Usuario no válido.');
        }

        $usuarioModel = new UsuarioPagoModel();
        $usuario      = $usuarioModel->find($idUsuario);
        if (!$usuario) {
            return redirect()->to(base_url('pagos/usuarios'))->with('error', 'El usuario no existe.');
        }

        $actualEnSesion = (int) session()->get('id_usuario_pago');
        if ($actualEnSesion === $idUsuario && $usuario->activo === 'SI') {
            return redirect()->back()->with('error', 'No puedes desactivar tu propia sesión activa.');
        }

        $nuevoEstado = ($usuario->activo === 'SI') ? 'NO' : 'SI';
        $usuarioModel->update($idUsuario, ['activo' => $nuevoEstado]);

        return redirect()->back()->with('success', 'Estado del usuario actualizado.');
    }
}