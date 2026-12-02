# Usuarios ficticios de desarrollo

El seeder puede aprovisionar nueve cuentas ficticias para Solicitante, Mesa de Partes, Responsable de área, Unidad Académica y Administrador. Está desactivado de forma predeterminada para impedir que una instalación pública reciba credenciales conocidas.

Para usarlo en un entorno local controlado:

1. Defina `DEVELOPMENT_USERS_ENABLED=true` en el `.env` local.
2. Defina `DEVELOPMENT_USERS_DEFAULT_PASSWORD` y, cuando una cuenta necesite otra clave, su variable `*_PASSWORD` específica.
3. Cambie los correos `*_EMAIL` si el entorno necesita identificadores distintos.
4. Ejecute `php artisan config:clear` y `php artisan db:seed`.

La lista completa de variables está en `.env.example`. Los valores reales deben permanecer únicamente en `.env` o en el gestor de secretos del alojamiento; nunca se deben versionar. El seeder es idempotente, normaliza los correos a minúsculas y actualiza una contraseña solo cuando no coincide, invalidando entonces las sesiones anteriores de esa cuenta.

En producción, mantenga `DEVELOPMENT_USERS_ENABLED=false`. Si se requiere un entorno demostrativo desplegado, habilítelo únicamente durante el aprovisionamiento, configure los secretos fuera de Git y vuelva a desactivarlo después de ejecutar el seeder.
