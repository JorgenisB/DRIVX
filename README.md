# DRIVX — Garage Digital

> Tu garage inteligente en el bolsillo. Combustible, mantenimiento, gastos y recordatorios en una sola app Android construida con Laravel + Vue 3 + NativePHP Mobile.

<br>

<p align="center">
  <img src="public/Img/Pantalla de carga.jpg" width="22%" alt="Pantalla de carga" />
  &nbsp;&nbsp;
  <img src="public/Img/Login.jpg" width="22%" alt="Login" />
  &nbsp;&nbsp;
  <img src="public/Img/Dashboard principal.jpg" width="22%" alt="Dashboard" />
  &nbsp;&nbsp;
  <img src="public/Img/Acciones rapidas.jpg" width="22%" alt="Acciones rápidas" />
</p>

<br>

## ¿Qué es DRIVX?

DRIVX es una aplicación Android de gestión vehicular construida como una **Hybrid Mobile App** usando [NativePHP Mobile](https://nativephp.com). El backend corre en Laravel 12 directamente dentro del APK — sin servidor externo — y el frontend está construido con Vue 3 + Inertia.js.

El usuario registra su vehículo y desde ahí lleva un control completo de:

- **Combustible** — cada repostaje con fecha, litros, coste y estación
- **Mantenimiento** — servicios, reparaciones y cambios con adjuntos fotográficos
- **Gastos** — seguros, multas, lavados y cualquier desembolso relacionado
- **Bitácora** — notas y eventos del vehículo
- **Recordatorios** — alertas manuales y automáticas generadas desde los registros de mantenimiento
- **Historial** — línea de tiempo completa de toda la actividad del vehículo
- **Dashboard** — vista ejecutiva con próximo mantenimiento, gasto mensual y actividad reciente

---

## Stack tecnológico

| Capa | Tecnología |
|---|---|
| Backend | Laravel 12 / PHP 8.4 |
| Frontend | Vue 3 + Inertia.js + TypeScript |
| Estilos | Tailwind CSS v4 |
| Componentes UI | shadcn/ui (reka-ui) |
| Mobile runtime | NativePHP Mobile v3 |
| Cámara / Galería | nativephp/mobile-camera |
| Notificaciones locales | ikromjon/nativephp-mobile-local-notifications |
| Autenticación | Laravel Fortify |
| Rutas tipadas | Laravel Wayfinder |
| Build tool | Vite 7 |
| Plataforma objetivo | Android 8.0+ (API 26+) |

---

## Módulos

### 🏠 Dashboard
Visión general del vehículo: foto, odómetro, próximo mantenimiento, gasto mensual y actividad reciente. Desde el botón flotante central se accede al menú de **Acciones Rápidas** para registrar cualquier evento sin navegar.

### 🚗 Vehículo (Garage)
Registro del vehículo principal con nombre, marca, modelo, año, matrícula, VIN, odómetro y foto tomada desde la cámara del dispositivo o la galería.

### ⛽ Combustible
Historial de repostajes con fecha, odómetro, volumen, coste total, precio por litro calculado automáticamente y nombre de la estación.

### 🔧 Mantenimiento
Registro de servicios y reparaciones con categoría, descripción, coste, taller, fecha de próxima revisión y adjunto fotográfico del comprobante.

### 💸 Gastos
Control de gastos adicionales categorizados: seguros, multas, lavados, accesorios y otros desembolsos.

### 📓 Bitácora
Notas y eventos libres asociados al vehículo — incidencias, citas, observaciones o cualquier otra anotación.

### 🔔 Recordatorios
Sistema de alertas con dos orígenes:
- **Manuales** — creados directamente por el usuario
- **Automáticos** — generados desde la fecha de próxima revisión de cada registro de mantenimiento

Los recordatorios se sincronizan con el sistema de notificaciones locales de Android.

### 📅 Historial
Línea de tiempo cronológica que consolida combustible, mantenimiento, gastos y notas en una sola vista.

---

## Requisitos de desarrollo

### Backend / Mobile
- PHP 8.2 o superior
- Composer
- Android Studio con SDK instalado (API 26+)
- Android Emulator o dispositivo físico con USB Debugging
- JDK 17
- NativePHP CLI (`nativephp/mobile`)

### Frontend
- Node.js 20 o superior
- npm

---

## Instalación y despliegue

### 1. Clonar el repositorio

```bash
git clone 
cd drivx
```

### 2. Instalar dependencias PHP

```bash
composer install
```

### 3. Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

Editar `.env` con los valores necesarios. Los más relevantes:

```env
APP_NAME=DRIVX
APP_ENV=local

DB_CONNECTION=sqlite
# DB_DATABASE=/ruta/absoluta/database/database.sqlite

NATIVEPHP_APP_ID=com.tuempresa.drivx
NATIVEPHP_APP_VERSION=1.0.0
```

### 4. Preparar la base de datos

```bash
touch database/database.sqlite   # solo si usas SQLite
php artisan migrate
```

### 5. Instalar dependencias JS y compilar assets

```bash
npm install
npm run build
```

### 6. Compilar y lanzar en Android

Asegúrate de tener un emulador corriendo o un dispositivo conectado:

```bash
php artisan native:run android --build=debug
```

El primer build tarda varios minutos porque instala Composer dentro del bundle. Los builds siguientes son más rápidos gracias a la caché de Gradle.

### 7. Generar APK de release

```bash
php artisan native:build android --build=release
```

El APK firmado quedará en `nativephp/android/app/build/outputs/apk/release/`.

---

## Estructura del proyecto

```
├── app/
│   ├── Http/Controllers/Drivx/   # Controladores de todos los módulos
│   ├── Http/Requests/Drivx/      # Form Requests con validación
│   └── Models/                   # Modelos Eloquent
├── database/
│   ├── migrations/               # Migraciones de todas las tablas
│   └── seeders/
├── nativephp/
│   └── android/                  # Proyecto Android nativo (Kotlin + Compose)
│       └── app/src/main/
│           ├── java/com/nativephp/mobile/
│           │   ├── bridge/       # PHPBridge — ejecuta PHP nativo
│           │   ├── network/      # WebViewManager, PHPWebViewClient
│           │   ├── security/     # CSRF y cookies
│           │   └── ui/           # MainActivity, splash screen
│           └── res/              # Iconos, temas, strings
├── resources/
│   ├── css/app.css               # Tailwind + tema oscuro DRIVX
│   └── js/
│       ├── pages/drivx/          # Páginas Vue (una por módulo)
│       ├── components/drivx/     # Componentes reutilizables
│       ├── layouts/              # AppMobileLayout
│       └── lib/
│           ├── drivx.ts          # Utilidades compartidas
│           └── native/           # Bridge con NativePHP (cámara, notificaciones)
├── routes/
│   ├── web.php                   # Todas las rutas autenticadas
│   └── settings.php              # Rutas de configuración de perfil
└── public/
    └── Img/                      # Capturas de pantalla del README
```

---

## Arquitectura mobile

DRIVX usa un patrón de **Hybrid Native App** único: el intérprete PHP corre embebido dentro del APK. Las peticiones del WebView son interceptadas por `WebViewManager.kt`, reconstruidas y enviadas al bridge PHP nativo, que ejecuta Laravel completo (routing, middleware, Eloquent, etc.) sin ningún servidor externo.

```
WebView (Vue 3 + Inertia)
        │  fetch / XHR
        ▼
WebViewManager.kt  ──intercepts──▶  PHPWebViewClient.kt
                                            │
                                            ▼
                                    PHPBridge.kt (JNI)
                                            │
                                            ▼
                                    PHP 8.4 (embebido)
                                            │
                                            ▼
                                    Laravel 12 (Router → Controller → Eloquent)
                                            │
                                            ▼
                                    SQLite (almacenamiento local del dispositivo)
```

---

## Variables de entorno relevantes

| Variable | Descripción | Ejemplo |
|---|---|---|
| `APP_NAME` | Nombre de la app en el launcher | `DRIVX` |
| `APP_KEY` | Clave de cifrado Laravel | generada con `php artisan key:generate` |
| `DB_CONNECTION` | Driver de base de datos | `sqlite` |
| `NATIVEPHP_APP_ID` | Package ID del APK | `com.drivx.app` |
| `NATIVEPHP_APP_VERSION` | Versión del APK | `1.0.0` |

---

## Iconos y branding

- **Ícono del launcher**: `nativephp/android/app/src/main/res/mipmap-*/ic_launcher.*`
- **Ícono automático por build**: colocar `public/icon.png` (1024×1024) — NativePHP lo instala automáticamente en todos los tamaños
- **Splash screen**: generada dinámicamente en Jetpack Compose desde `MainActivity.kt` con los colores del tema
- **Colores principales**:
  - Fondo: `#05010A`
  - Primario (rosa): `#FF2D7A`
  - Acento (morado): `#8034FF`

---

## Notas adicionales

- La app funciona **completamente offline** — no requiere conexión a internet en ningún módulo
- Las fotos de vehículos y comprobantes de mantenimiento se almacenan en el almacenamiento privado del dispositivo
- Las notificaciones locales se sincronizan automáticamente al crear o editar recordatorios
- El build de debug no ofusca el código; el build de release requiere un keystore configurado en `local.properties`

---

## Licencia

Copyright (c) 2026 Jorgenis Belen

All rights reserved.

This software and its source code are the exclusive property of the author.
No part of this software may be used, copied, modified, or distributed
without explicit permission.
