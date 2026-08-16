<?php

use App\Http\Middleware\EnsureStudentToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('student.login'));

        $middleware->alias([
            'student.token' => EnsureStudentToken::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        /*
         | 419 (CSRF) كان يعرض صفحة "Page Expired" الإنجليزية. يحدث عند الإرسال
         | المزدوج لنموذج الرمز، أو بعد ترك الصفحة مفتوحة أطول من مدة الجلسة.
         | نحوّله لوجهة عربية صحيحة. ملاحظة: Laravel يحوّل TokenMismatchException
         | إلى HttpException قبل استدعاء render()، لذا يلزم respond() هنا.
         */
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() !== 419 || $request->expectsJson() || $request->is('api/*')) {
                return $response;
            }

            if ($request->is(trim((string) config('panel.path'), '/').'*')) {
                return redirect()
                    ->route('filament.admin.auth.login')
                    ->withErrors(['email' => 'انتهت صلاحية الصفحة. أعد تسجيل الدخول.']);
            }

            // نجح تسجيل الدخول فعلًا وهذا إرسال مكرر — لا تعيديها لصفحة الدخول
            if (Auth::check()) {
                return redirect()->route('student.home');
            }

            return redirect()
                ->route('student.login')
                ->withErrors(['phone' => 'انتهت صلاحية الصفحة. أعيدي إدخال رقم الجوال.']);
        });
    })->create();
