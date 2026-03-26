Estructura del proyecto
coffee_app/
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   └── recomendacion_engine.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js
├── pages/
│   ├── recomendacion.php
│   ├── menu.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   ├── profile.php
│   └── logout.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── cafes.php
│   ├── fincas.php
│   ├── pedidos.php
│   ├── valoraciones.php
│   └── roles.php
├── caficultor/
│   ├── dashboard_caficultor.php
│   ├── estadisticas.php
│   ├── mi_finca.php
│   └── mis_cafes.php
├── barista/
│   ├── actualizar_pedido.php
│   ├── dashboard_barista.php
│   ├── pedidos.php
│   └── preparacion.php
├── cliente/
│   ├── dashboard_cliente.php
│   ├── historial.php
│   └── pasaporte.php
├── database/
│   ├── schema.sql
│   └── cafes_seed.sql
├── api/
│   ├── get_recomendacion.php
│   └── renew_session.php
└── index.php