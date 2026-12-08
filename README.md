# Cobranza & Cartera AR — Gestión de Cobranza y Recuperación de Cartera

Aplicación web desarrollada en **PHP 8 (PDO)**, **MySQL**, **Bootstrap 5** y **JavaScript** orientada al seguimiento de cuentas por cobrar, facturas vencidas y por vencer, promesas de pago, abonos y bitácora de recuperación de cartera.

## Funcionalidades principales
- **Panel de cartera y antigüedad de saldo:** indicadores de cartera pendiente, saldo vencido y total recuperado, con cálculo automático de días de atraso.
- **Tasa de referencia configurable:** conversión orientativa de USD a moneda secundaria editable desde el panel principal.
- **Etapas de cobranza y promesas de pago:** seguimiento por estado (*Al día*, *Recordatorio Enviado*, *Promesa de Pago*, *En Mora*, *Pagada*) y registro de fecha de promesa.
- **Registro de abonos y bitácora cronológica:** carga de pagos parciales o totales con cierre automático al liquidar y registro histórico de gestiones.
- **Recordatorio rápido listo para copiar:** generación automática de un mensaje de cobro con saldo actual y equivalente en moneda secundaria para WhatsApp o correo.

## Demo en vivo
- **URL:** http://juanvivas92.rf.gd/cobranza/login.php
- Cuenta con botón de **Acceso Demo con 1 Clic** para pruebas rápidas.

## Instalación local
1. Crea una base de datos en MySQL (por ejemplo `collections_tracker`).
2. Importa el script `sql/database.sql`.
3. Configura tus credenciales en `config/db.php`.
4. Sirve la carpeta del proyecto en tu servidor local (Apache/PHP 8+) y abre `login.php`.
