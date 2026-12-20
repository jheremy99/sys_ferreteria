# SysFerretería (PHP MVC + Bootstrap 5 + MySQL)

1. Inicia Laragon (Apache + MySQL).
2. Abre http://localhost/sys_ferreteria/
3. La primera vez se crea sola la base `sys_ferreteria` (root, sin contraseña) con datos de ejemplo.
4. Usuario: `admin` · Contraseña: `admin123`

Módulos listos: Login, Dashboard, Empresa (logo, moneda, separadores...), Respaldo / Restauración / Reset.
El resto de módulos del menú aparecen como "Pronto".
Para cambiar la conexión edita `config/config.php`.

## Inteligencia artificial (solo Administrador)
- **Asistente IA** (`Inteligencia > Asistente IA`): preguntas en lenguaje natural → tabla, gráfico, resumen, SQL, CSV, favoritas e historial.
- **Chat IA** (`Inteligencia > Chat IA` y burbuja flotante en todas las pantallas): conversa sobre tus datos y sobre cómo usar el sistema.
- Activación gratis: crea una clave en https://aistudio.google.com/apikey y pégala en «Configurar IA» (también Groq, OpenRouter u Ollama local).
- Seguridad: la IA solo ve vistas de lectura `v_ia_*`; su SQL se valida (solo SELECT), se ejecuta en una transacción de solo lectura con límite de tiempo y de 500 filas. La clave se guarda cifrada (AES-256-GCM) con `config/secret.key` (no se expone por web ni debe copiarse a otros equipos).
- La IA no registra ni modifica datos.

## CRM avanzado (menú Relaciones → CRM)
- **Panel CRM:** KPIs, embudo de ventas, segmentos de clientes, agenda del día, clientes a reactivar y cumpleaños.
- **Pipeline de ventas:** tablero kanban con arrastrar y soltar (Prospecto → Contactado → Propuesta → Negociación → Ganada / Perdida con motivo).
- **Clientes 360°:** segmentación automática (VIP, Frecuente, Nuevo, Regular, En riesgo, Inactivo, Prospecto), ficha con línea de tiempo (ventas, pedidos, actividades), productos favoritos, datos CRM (origen, cumpleaños, etiquetas, vendedor asignado) y exportación CSV.
- **Agenda de seguimiento:** tareas y recordatorios (vencidas / hoy / próximas), completar y posponer.
- **Campañas WhatsApp:** público por segmento, deuda o cumpleaños; plantillas con {nombre}, {empresa}, {deuda}; envío manual por wa.me con registro en el historial del cliente.
- Las oportunidades y actividades también están disponibles para el Asistente IA / Chat IA (vistas `v_ia_oportunidades`, `v_ia_actividades_crm`).
