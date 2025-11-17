<?php

namespace Database\Seeders;

use App\Models\NotificationsMail\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
    [
    'key' => 'creacion.incidente',
    'locale' => 'es',
    'subject' => 'INC {{ $payload["ticket"] ?? "SIN-ID" }} creado por {{ $payload["author"] ?? "Sistema" }}',
    'body_blade' => <<<HTML
<html>
  <body style="font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px;">
    <h1 style="color: #333;">Nuevo incidente {{ \$payload["ticket"] ?? "" }}</h1>
    <p><strong>Título:</strong> {{ \$payload["title"] ?? "Sin título" }}</p>
    <p><strong>Descripción:</strong> {{ \$payload["description"] ?? "Sin descripción" }}</p>
    <p><a href="{{ \$payload["url"] ?? "#" }}" style="color: #007bff;">Ver detalle</a></p>
    <p>Gracias,<br>{{ config('app.name') }}</p>
  </body>
</html>
HTML,
    'variables' => ['ticket','title','author','url','description'],
  ],
  [
    'key' => 'modificacion.incidente',
    'locale' => 'es',
    'subject' => 'INC {{ $payload["ticket"] ?? "SIN-ID" }} actualizado por {{ $payload["author"] ?? "Sistema" }}',
    'body_blade' => <<<HTML
<html>
  <body style="font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px;">
    <h1 style="color: #333;">Incidente actualizado {{ \$payload["ticket"] ?? "" }}</h1>
    <p><strong>Título:</strong> {{ \$payload["title"] ?? "Sin título" }}</p>
    <p><strong>Descripción:</strong> {{ \$payload["description"] ?? "Sin descripción" }}</p>

    @if(!empty(\$payload['changes']))
      <h3>Cambios:</h3>
      <ul>
        @foreach(\$payload['changes'] as \$field => \$c)
          <li><strong>{{ \$field }}:</strong> {{ \$c['old'] ?? '—' }} → {{ \$c['new'] ?? '—' }}</li>
        @endforeach
      </ul>
    @endif

    <p><a href="{{ \$payload["url"] ?? "#" }}" style="color: #007bff;">Ver detalle</a></p>
    <p>Gracias,<br>{{ config('app.name') }}</p>
  </body>
</html>
HTML,
    'variables' => ['ticket','title','author','url','description','changes'],
  ],
[
    'key' => 'notificacion.inicio',
    'locale' => 'es',
    'subject' => 'Notificación Kentro360 - {{ $payload["title"] ?? "Nueva funcionalidad agregada" }}',
    'body_blade' => <<<HTML
<html>
  <body style="font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px;">
    <h1 style="color: #333;">Notificación Kentro360</h1>
    <p><strong>Título:</strong> {{ \$payload["title"] ?? "Nueva funcionalidad agregada" }}</p>
    <p><strong>Detalle:</strong> {{ \$payload["description"] ?? "" }}</p>
    <p><a href="{{ \$payload["url"] ?? "#" }}" style="color: #007bff;">Ver detalle</a></p>
    <p>Gracias,<br>{{ config('app.name') }}</p>
  </body>
</html>
HTML,
    'variables' => ['title','url','description'],
]
    // Puedes seguir agregando más plantillas aquí...
];

foreach ($templates as $template) {
    EmailTemplate::updateOrCreate(
        ['key' => $template['key'], 'locale' => $template['locale']],
        [
            'subject'     => $template['subject'],
            'body_blade'  => $template['body_blade'],
            'from_name'   => config('mail.from.name'),
            'from_email'  => config('mail.from.address'),
            'variables'   => $template['variables'],
            'is_active'   => true,
        ]
    );
}

    }
}
