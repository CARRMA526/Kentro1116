<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable)
    {
        // Si quieres que el link apunte al backend (por defecto):
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        // O si tienes un frontend separado:
        // $url = rtrim(config('app.frontend_url'), '/').'/reset-password/'.$this->token.'?email='.urlencode($notifiable->email);

        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Instrucciones para restablecer tu contraseña')
            ->greeting('¡Hola '.($notifiable->name ?? '').'!')
            ->line('Recibimos una solicitud para restablecer tu contraseña.')
            ->action('Restablecer clave', $url)
            ->line("Este enlace caduca en {$minutes} minutos.")
            ->line('Si no solicitaste este cambio, puedes ignorar este correo.')
            ->salutation('Saludos, '.config('app.name'));
    }
}
