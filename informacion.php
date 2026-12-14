<?php
session_start();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Información Importante - Villa Aloysius</title>
    <link rel="stylesheet" href="assets/estilos.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .info-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .info-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 3px solid var(--azul-boton);
        }
        
        .info-header h1 {
            color: var(--azul-oscuro);
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .info-header .subtitle {
            color: #718096;
            font-size: 1.2rem;
            font-style: italic;
        }
        
        .info-section {
            margin-bottom: 2.5rem;
        }
        
        .info-section h2 {
            color: var(--azul-boton);
            font-size: 1.6rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .info-section p {
            color: #4a5568;
            font-size: 1.05rem;
            line-height: 1.8;
            margin-bottom: 1rem;
        }
        
        .info-section ul {
            color: #4a5568;
            font-size: 1.05rem;
            line-height: 1.8;
            margin-left: 2rem;
        }
        
        .highlight-box {
            background: linear-gradient(135deg, #fed7d7 0%, #feb2b2 100%);
            border-left: 5px solid #e53e3e;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        .highlight-box h3 {
            color: #c53030;
            font-size: 1.3rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .highlight-box p {
            color: #742a2a;
            font-size: 1rem;
            margin: 0;
        }
        
        .info-box {
            background: #ebf8ff;
            border-left: 5px solid #3182ce;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        .info-box h3 {
            color: #2c5282;
            font-size: 1.3rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .info-box p {
            color: #2a4365;
            font-size: 1rem;
            margin: 0;
        }
        
        /* ====== NUEVA SECCIÓN: ACTIVIDADES CON LAS NIÑAS ====== */
        .actividades-box {
            background: linear-gradient(135deg, #fefcbf 0%, #fbd38d 100%);
            border-left: 5px solid #d69e2e;
            padding: 2rem;
            border-radius: 15px;
            margin: 2rem 0;
        }
        
        .actividades-box h3 {
            color: #744210;
            font-size: 1.4rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .actividades-box p {
            color: #744210;
            font-size: 1rem;
            margin-bottom: 1rem;
        }
        
        .actividades-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .actividad-item {
            background: white;
            padding: 1.2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        
        .actividad-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.12);
        }
        
        .actividad-item .emoji {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .actividad-item .nombre {
            font-weight: bold;
            color: #744210;
            font-size: 1rem;
        }
        
        .actividad-item .desc {
            font-size: 0.85rem;
            color: #975a16;
            margin-top: 0.3rem;
        }
        
        /* ====== NUEVA SECCIÓN: VIDEO ====== */
        .video-section {
            margin: 2.5rem 0;
            text-align: center;
        }
        
        .video-section h2 {
            color: var(--azul-boton);
            font-size: 1.6rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
        }
        
        .video-section > p {
            color: #4a5568;
            font-size: 1.05rem;
            margin-bottom: 1.5rem;
        }
        
        .video-wrapper {
            position: relative;
            padding-bottom: 56.25%; /* Ratio 16:9 */
            height: 0;
            overflow: hidden;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            background: #000;
        }
        
        .video-wrapper iframe,
        .video-wrapper video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        
        .success-box {
            background: #c6f6d5;
            border-left: 5px solid #48bb78;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        .success-box h3 {
            color: #276749;
            font-size: 1.3rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .success-box p {
            color: #22543d;
            font-size: 1rem;
            margin: 0;
        }
        
        .icon-large {
            font-size: 1.5rem;
        }
        
        .back-button {
            display: block;
            width: fit-content;
            margin: 2rem auto;
            background: var(--azul-boton);
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3);
        }
        
        .back-button:hover {
            background: var(--azul-boton-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(90, 103, 216, 0.4);
        }
        
        @media (max-width: 768px) {
            .info-card { padding: 2rem 1.5rem; }
            .info-header h1 { font-size: 1.8rem; }
            .info-section h2 { font-size: 1.3rem; }
            .actividades-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
    <div class="info-container">
        <div class="info-card">
            
            <div class="info-header">
                <h1>🏡 Villa Aloysius</h1>
                <p class="subtitle">Un lugar de retiro espiritual, no un hotel comercial</p>
            </div>

            <div class="info-section">
                <h2><span class="icon-large">🙏</span> ¿Qué es Villa Aloysius?</h2>
                <p>
                    Villa Aloysius es un espacio dedicado al retiro espiritual, la reflexión y el encuentro comunitario. 
                    <strong>No somos un hotel</strong> ni un centro turístico convencional. Somos una casa de acogida que 
                    prepara con amor y dedicación cada estancia para nuestros visitantes.
                </p>
                <p>
                    Cada reservación que recibimos representa un compromiso sagrado: el de brindarte un espacio 
                    de paz, alimentación nutritiva y atención personalizada durante tu tiempo con nosotros.
                </p>
            </div>

            <!-- ====== NUEVA SECCIÓN: ACTIVIDADES CON LAS NIÑAS ====== -->
            <div class="actividades-box">
                <h3><span class="icon-large">🌸</span> Comparte momentos con nuestras niñas</h3>
                <p>
                    Una de las experiencias más hermosas que vivirás en Villa Aloysius es la posibilidad de 
                    <strong>compartir con las niñas</strong> que habitan este lugar. Ellas son el corazón de nuestra casa, 
                    y con gusto puedes participar en sus actividades diarias:
                </p>
                <div class="actividades-grid">
                    <div class="actividad-item">
                        <span class="emoji">🙏</span>
                        <div class="nombre">Orar</div>
                        <div class="desc">Rezar junto a ellas en la capilla</div>
                    </div>
                    <div class="actividad-item">
                        <span class="emoji">🎮</span>
                        <div class="nombre">Jugar</div>
                        <div class="desc">Compartir juegos y risas</div>
                    </div>
                    <div class="actividad-item">
                        <span class="emoji">⛪</span>
                        <div class="nombre">Asistir a misa</div>
                        <div class="desc">Participar en las celebraciones</div>
                    </div>
                    <div class="actividad-item">
                        <span class="emoji">📖</span>
                        <div class="nombre">Aprender</div>
                        <div class="desc">Compartir historias y valores</div>
                    </div>
                </div>
                <p style="margin-top: 1.5rem; text-align: center; font-style: italic;">
                    ✨ Estos momentos no tienen precio, pero sí requieren respeto, delicadeza y cariño.
                </p>
            </div>

            <div class="info-section">
                <h2><span class="icon-large">🛒</span> ¿Qué sucede cuando aprueban tu reservación?</h2>
                <p>
                    Una vez que tu solicitud es <strong>aprobada por nuestro equipo administrativo</strong>, 
                    comienza un proceso de preparación que incluye:
                </p>
                <ul>
                    <li>✅ <strong>Compra de insumos:</strong> Adquirimos alimentos frescos y productos específicos según el número de personas confirmadas.</li>
                    <li>✅ <strong>Preparación de espacios:</strong> Acondicionamos dormitorios, auditorios, capillas y áreas comunes según tus necesidades.</li>
                    <li>✅ <strong>Asignación de personal:</strong> Coordinamos al equipo que te atenderá durante tu estancia.</li>
                    <li>✅ <strong>Reserva de recursos:</strong> Bloqueamos fechas y espacios que ya no estarán disponibles para otros grupos.</li>
                </ul>
            </div>

            <div class="highlight-box">
                <h3><span class="icon-large">⚠️</span> Importante: Tu compromiso es fundamental</h3>
                <p>
                    Cuando una reservación es aprobada y el grupo <strong>no se presenta el día acordado</strong>, 
                    todos los recursos ya han sido invertidos. Los insumos perecederos se pierden, el personal 
                    fue asignado y los espacios quedaron bloqueados sin posibilidad de ser utilizados por otros visitantes.
                </p>
                <p style="margin-top: 1rem; font-weight: bold;">
                    Esto representa una <strong>pérdida económica significativa</strong> para Villa Aloysius 
                    y afecta nuestra capacidad de servir a otras comunidades que sí necesitan nuestros espacios.
                </p>
            </div>

            <div class="info-section">
                <h2><span class="icon-large">💡</span> Te pedimos que seas consciente</h2>
                <p>
                    Antes de solicitar una reservación, por favor considera:
                </p>
                <ul>
                    <li>📅 <strong>Confirma las fechas</strong> con todos los participantes antes de reservar.</li>
                    <li>👥 <strong>Verifica la asistencia</strong> de cada persona que incluirás en la reservación.</li>
                    <li>⏰ <strong>Respeta los tiempos</strong> de llegada acordados para que podamos atenderte adecuadamente.</li>
                    <li>📞 <strong>Comunica cambios</strong> con la mayor anticipación posible si surge alguna eventualidad.</li>
                </ul>
            </div>

            <!-- ====== NUEVA SECCIÓN: VIDEO ====== -->
            <div class="video-section">
                <h2><span class="icon-large">🎬</span> Conoce Villa Aloysius en video</h2>
                <p>Te invitamos a ver este breve video para que conozcas el lugar, su ambiente y a las personas que lo hacen posible.</p>
                
                <!-- OPCIÓN A: VIDEO DE YOUTUBE (recomendado) -->
                <!-- Reemplaza TU_ID_DE_VIDEO con el código que aparece después de "watch?v=" en la URL de YouTube -->
                <div class="video-wrapper">
                    <iframe 
                        src="https://www.youtube.com/embed/TU_ID_DE_VIDEO" 
                        title="Villa Aloysius - Video de presentación"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen>
                    </iframe>
                </div>
                
                <!-- OPCIÓN B: VIDEO LOCAL (descomenta y borra el iframe de arriba si usas esta) -->
                <!--
                <div class="video-wrapper">
                    <video controls poster="assets/img/video-poster.jpg">
                        <source src="assets/video/villa-aloycius.mp4" type="video/mp4">
                        Tu navegador no soporta videos HTML5.
                    </video>
                </div>
                -->
            </div>

            <div class="info-box">
                <h3><span class="icon-large">🤝</span> Nuestro compromiso contigo</h3>
                <p>
                    Nosotros nos comprometemos a brindarte un espacio digno, limpio, seguro y lleno de paz. 
                    Preparamos todo con anticipación para que tu experiencia sea inolvidable. Solo te pedimos 
                    que tú también honres este compromiso presentándote en la fecha acordada.
                </p>
            </div>

            <div class="success-box">
                <h3><span class="icon-large">✨</span> Juntos hacemos posible este sueño</h3>
                <p>
                    Villa Aloysius existe gracias a la responsabilidad y el respeto mutuo entre todos los que 
                    formamos esta comunidad. Tu conciencia al reservar nos ayuda a seguir siendo un refugio 
                    para quienes buscan paz, espiritualidad y encuentro.
                </p>
                <p style="margin-top: 1rem; font-weight: bold; text-align: center; font-size: 1.1rem;">
                    ¡Gracias por ser parte de esta experiencia! 🙏
                </p>
            </div>

        </div>

        <a href="index.php" class="back-button">← Volver a la Bienvenida</a>
    </div>

    <script src="assets/js/sonidos.js"></script>
</body>
</html>