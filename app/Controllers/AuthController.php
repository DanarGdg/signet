<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\User;
use App\Models\AcademicUnit;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Helpers\Validator;

class AuthController extends Controller {
    public function loginForm(Request $request, Response $response): void {
        if (Session::has('user')) {
            $this->redirect('/dashboard');
        }

        $this->render('auth.login', [
            'title' => 'Masuk Akun'
        ], 'auth');
    }

    public function login(Request $request, Response $response): void {
        $identifier = trim((string) $request->input('identifier', ''));
        $password = (string) $request->input('password', '');

        $validator = new Validator();
        if (!$validator->validate(['identifier' => $identifier, 'password' => $password], [
            'identifier' => 'required',
            'password'   => 'required',
        ])) {
            Flash::set('danger', 'Harap isi email/NIM dan kata sandi Anda.');
            $this->redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByNimOrEmail($identifier);

        if (!$user || !password_verify($password, $user['password'])) {
            Flash::set('danger', 'Email / NIM atau kata sandi yang Anda masukkan salah.');
            $this->redirect('/login');
        }

        if ((int) $user['is_active'] !== 1) {
            Flash::set('danger', 'Akun Anda sedang dinonaktifkan. Hubungi bagian Tata Usaha.');
            $this->redirect('/login');
        }

        unset($user['password']);
        Session::set('user', $user);
        Session::set('user_id', (int) $user['id']);
        Session::set('role', $user['role']);
        Session::set('name', $user['name']);
        if (!empty($user['student_id'])) {
            Session::set('student_id', (int) $user['student_id']);
        }
        if (!empty($user['staff_id'])) {
            Session::set('staff_id', (int) $user['staff_id']);
        }
        if (!empty($user['lecturer_id'])) {
            Session::set('lecturer_id', (int) $user['lecturer_id']);
        }

        \App\Helpers\AuditLog::log('auth.login', "Pengguna {$user['name']} berhasil masuk.", null, (int)$user['id']);

        Flash::set('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        $this->redirect('/dashboard');
    }

    public function registerForm(Request $request, Response $response): void {
        if (Session::has('user')) {
            $this->redirect('/dashboard');
        }

        $unitModel = new AcademicUnit();
        $units = $unitModel->all();

        $this->render('auth.register', [
            'title' => 'Pendaftaran Akun Mahasiswa',
            'units' => $units,
        ], 'auth');
    }

    public function register(Request $request, Response $response): void {
        $data = $request->getBody();

        $validator = new Validator();
        $rules = [
            'name'             => 'required|min:3|max:100',
            'nim'              => 'required|min:5|max:30|unique:students,nim',
            'email'            => 'required|email|unique:users,email',
            'academic_unit_id' => 'required',
            'password'         => 'required|min:6',
            'password_confirm' => 'required|matches:password',
        ];

        if (!$validator->validate($data, $rules)) {
            Session::set('old_input', $data);
            Session::set('form_errors', $validator->getErrors());
            Flash::set('danger', 'Mohon lengkapi formulir dengan benar.');
            $this->redirect('/register');
        }

        $userModel = new User();
        $userModel->registerStudent($data);

        Session::remove('old_input');
        Session::remove('form_errors');

        Flash::set('success', 'Pendaftaran berhasil! Silakan masuk dengan akun baru Anda.');
        $this->redirect('/login');
    }

    public function logout(Request $request, Response $response): void {
        \App\Helpers\AuditLog::log('auth.logout', "Pengguna keluar dari sistem.");
        Session::destroy();
        $this->redirect('/login');
    }
}
