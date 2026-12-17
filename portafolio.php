<?php
require_once "DB.php";
require_once "vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$id_sesion = null;
if (isset($_SESSION['id'])) {
    $id_sesion = $_SESSION['id'];
} elseif (isset($_SESSION['usuario_id'])) {
    $id_sesion = $_SESSION['usuario_id'];
}

if ($id_sesion) {
    $stmtCheck = $pdo->prepare("
        SELECT u.nombre, u.activo, u.id_rol, r.estatus
        FROM usuarios u 
        INNER JOIN roles r ON u.id_rol = r.id 
        WHERE u.id = :id
    ");
    $stmtCheck->execute([':id' => $id_sesion]);
    $fila = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        session_unset();
        session_destroy();
        header("Location: index.php?eliminado=1");
        exit();
    }

    if (intval($fila['activo']) === 0) {
        session_unset();
        session_destroy();
        header("Location: index.php?restringido=1");
        exit();
    }

    $_SESSION['id']         = $id_sesion;
    $_SESSION['usuario_id'] = $id_sesion;
    $_SESSION['nombre']     = $fila['nombre'];
    $_SESSION['id_rol']     = intval($fila['id_rol']);
    $_SESSION['estatus']    = intval($fila['estatus']);
}

$sesion_activa  = !empty($id_sesion);
$es_admin       = (isset($_SESSION['estatus']) && intval($_SESSION['estatus']) === 1) || (isset($_SESSION['id_rol']) && intval($_SESSION['id_rol']) === 1);
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';
$vista_inicial  = 'Inicio';

$mensaje_contacto = '';
$tipo_contacto = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_contacto'])) {
    $vista_inicial = 'Contacto';
    $nombre_c  = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');
    $correo_c  = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $asunto_c  = trim(isset($_POST['asunto']) ? $_POST['asunto'] : '');
    $mensaje_c = trim(isset($_POST['mensaje']) ? $_POST['mensaje'] : '');

    if (empty($nombre_c) or empty($correo_c) or empty($asunto_c) or empty($mensaje_c)) {
        $mensaje_contacto = 'Por favor completa todos los campos del formulario.';
        $tipo_contacto = 'error';
    } elseif (!filter_var($correo_c, FILTER_VALIDATE_EMAIL)) {
        $mensaje_contacto = 'Ingresa un correo electrónico válido.';
        $tipo_contacto = 'error';
    } else {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'yicelcastro1234@gmail.com';
            $mail->Password   = 'unvkcnzvrtuvjhhv';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom('yicelcastro1234@gmail.com', 'Portafolio Web - Yicel Castro');
            $mail->addAddress('yicelcastro1234@gmail.com', 'Administrador Portafolio');
            $mail->addReplyTo($correo_c, $nombre_c);

            $mail->isHTML(true);
            $mail->Subject = 'Nuevo mensaje de contacto: ' . $asunto_c;
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; padding: 20px; background: #f4f4f9; color: #222;'>
                    <h2 style='color: #8956F1;'>Nuevo mensaje desde tu Portafolio Web</h2>
                    <p><strong>Nombre:</strong> " . htmlspecialchars($nombre_c) . "</p>
                    <p><strong>Correo:</strong> " . htmlspecialchars($correo_c) . "</p>
                    <p><strong>Asunto:</strong> " . htmlspecialchars($asunto_c) . "</p>
                    <hr style='border: 1px solid #ddd;'>
                    <p><strong>Mensaje:</strong><br>" . nl2br(htmlspecialchars($mensaje_c)) . "</p>
                </div>
            ";
            $mail->AltBody = "Nombre: $nombre_c\nCorreo: $correo_c\nAsunto: $asunto_c\n\nMensaje:\n$mensaje_c";

            $mail->send();
            $mensaje_contacto = '¡Mensaje enviado correctamente! Me pondré en contacto contigo pronto.';
            $tipo_contacto = 'exito';
        } catch (Exception $e) {
            $mensaje_contacto = 'No se pudo enviar el correo. Verifica la configuración SMTP: ' . $mail->ErrorInfo;
            $tipo_contacto = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portafolio Web - Yicel Castro</title>
    <link rel="stylesheet" href="CSS/style.css?v=32">
</head>
<body data-vista="<?php echo htmlspecialchars($vista_inicial); ?>">

    <!-- BARRA DE NAVEGACIÓN -->
    <header class="navbar">
        <a href="#Inicio" class="logo" data-vista="Inicio" onclick="mostrarApartado('Inicio'); return false;">Yicel Castro</a>

        <button class="hamburguesa" id="btn-hambur" aria-label="Abrir menú">☰</button>

        <ul class="navmenu" id="nav-menu">
            <li><a href="#Inicio" class="nav-link" data-vista="Inicio" onclick="mostrarApartado('Inicio'); return false;">Inicio</a></li>
            <li><a href="#SobreMi" class="nav-link" data-vista="SobreMi" onclick="mostrarApartado('SobreMi'); return false;">Sobre mí</a></li>
            <li><a href="#Proyectos" class="nav-link" data-vista="Proyectos" onclick="mostrarApartado('Proyectos'); return false;">Proyectos</a></li>
            <li><a href="#Habilidades" class="nav-link" data-vista="Habilidades" onclick="mostrarApartado('Habilidades'); return false;">Habilidades</a></li>
            <li><a href="#Contacto" class="nav-link" data-vista="Contacto" onclick="mostrarApartado('Contacto'); return false;">Contacto</a></li>
            
            <?php if ($sesion_activa): ?>
                <li class="saludo-nav">Hola, <span><?php echo htmlspecialchars($nombre_usuario); ?></span></li>
                <?php if ($es_admin): ?>
                    <li><a href="admin.php" class="btn-login-nav" style="background: #28a745; box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);">⚙️ Panel Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="btn-login-nav logout">Cerrar sesión</a></li>
            <?php else: ?>
                <li><a href="index.php" class="btn-login-nav">Iniciar sesión</a></li>
                <li><a href="usuarios.php" class="btn-login-nav">Registrarse</a></li>
            <?php endif; ?>
        </ul>
    </header>

    <!-- CONTENEDOR PRINCIPAL DE VISTAS ÚNICAS -->
    <div class="contenedor-vistas">

        <!-- VISTA 1: INICIO -->
        <main class="vista-pantalla contenedor-inicio activa" id="Inicio">
            <div class="inicio-foto">
                <img src="Imagenes/foto_yicel.jpeg" alt="Foto de Yicel">
            </div>

            <div class="inicio-info">
                <h1>Hola, soy <span>Yicel Castro</span></h1>
                <h2 class="profesion-inicio">Ing. en Tecnologías de la Información e Innovación Digital</h2>
                <p>
                    Apasionada por el desarrollo de aplicaciones web full-stack, bases de datos relacionales y soluciones seguras en la nube.
                </p>
                
                <div class="botones-cv">
                    <a href="Imagenes/cv_yicel.pdf" target="_blank" class="btn-cv">👁️ Visualizar CV</a>
                    <?php if ($sesion_activa): ?>
                        <a href="Imagenes/cv_yicel.pdf" download="CV_Yicel_Castro.pdf" class="btn-cv btn-cv-descargar">💾 Descargar CV</a>
                    <?php else: ?>
                        <a href="index.php" class="btn-cv btn-cv-descargar btn-bloqueado" title="Inicia sesión para desbloquear">🔒 Descargar CV (bloqueado)</a>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- VISTA 2: SOBRE MÍ -->
        <section class="vista-pantalla seccion-sobremi" id="SobreMi">
            <h2 class="titulo-seccion">Sobre <span>Mí</span></h2>

            <div class="tarjeta-sobremi">
                <div class="col-bio">
                    <div class="sobremi-header-foto">
                        <img src="Imagenes/foto_yicel.jpeg" alt="Yicel Castro" class="foto-sobremi">
                        <div>
                            <h3 class="nombre-bio">Idalmis Yicel Castro Llanes</h3>
                            <span class="badge-carrera">Ing. en TI e Innovación Digital</span>
                        </div>
                    </div>
                    
                    <p class="texto-bio">
                        <strong>Formación Académica:</strong> Estudiante en la <strong>Universidad Politécnica del Valle del Évora (UPVE)</strong>, especializada en ingeniería de software, desarrollo web/móvil y arquitectura de datos.
                    </p>
                    <p class="texto-bio">
                        <strong>Experiencia:</strong> Desarrollo de sistemas de gestión académica y empresarial bajo arquitectura MVC, documentación técnica bajo estándar ERS IEEE 830, administración de bases de datos relacionales y diseño de interfaces responsivas UI/UX.
                    </p>

                    <ul class="datos-personales">
                        <li><strong>📍 Ubicación:</strong> La Reforma, Angostura, Sinaloa, México</li>
                        <li><strong>✉️ Correo:</strong> yicelcastro1234@gmail.com</li>
                        <li><strong>📞 Teléfono:</strong> +52 673 108 1468</li>
                        <li><strong>🎓 Disponibilidad:</strong> Proyectos web y estadías profesionales</li>
                    </ul>
                </div>

                <div class="col-habilidades">
                    <h3 class="subtitulo-hab">Áreas de Especialización</h3>
                    
                    <div class="grid-habilidades">
                        <div class="item-skill">
                            <span class="icon-skill">💻</span>
                            <div>
                                <strong>Desarrollo Web Full-Stack</strong>
                                <p>HTML5, CSS3, JavaScript, PHP (PDO)</p>
                            </div>
                        </div>

                        <div class="item-skill">
                            <span class="icon-skill">🗄️</span>
                            <div>
                                <strong>Bases de Datos</strong>
                                <p>MySQL, SQL Server, Modelado ERD, SQL</p>
                            </div>
                        </div>

                        <div class="item-skill">
                            <span class="icon-skill">📋</span>
                            <div>
                                <strong>Ingeniería de Software</strong>
                                <p>Estándar IEEE 830, Arquitectura MVC</p>
                            </div>
                        </div>

                        <div class="item-skill">
                            <span class="icon-skill">☁️</span>
                            <div>
                                <strong>Seguridad & Nube</strong>
                                <p>Despliegue web y seguridad de datos</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- VISTA 3: PROYECTOS -->
        <section class="vista-pantalla seccion-actividades" id="Proyectos">
            <h2 class="titulo-seccion">Mis <span>Proyectos</span></h2>

            <div class="grid-fichas">
                
                <!-- Proyecto 01 -->
                <div class="ficha-card">
                    <div class="ficha-inner">
                        <div class="ficha-frente">
                            <div class="frente-header">
                                <span class="badget">Proyecto 01</span>
                                <h3>Cafetería Smart</h3>
                            </div>
                            <div class="contenedor-img">
                                <img src="https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=500&auto=format&fit=crop" alt="Cafetería Smart">
                            </div>
                            <p class="indicador">Ver detalles ➔</p>
                        </div>
                        <div class="ficha-atras">
                            <h3>Cafetería Smart</h3>
                            <p class="resumen">Especificación ERS IEEE 830 para gestión de pedidos, caja e inventario web/móvil.</p>
                            <div class="acciones-doc">
                                <a href="Imagenes/sistema_cafeteria.pdf" target="_blank" class="btn-descargar btn-ver">👁️ Visualizar</a>
                                <?php if ($sesion_activa): ?>
                                    <a href="Imagenes/sistema_cafeteria.pdf" download class="btn-descargar btn-b-descargar">💾 Descargar</a>
                                <?php else: ?>
                                    <a href="index.php" class="btn-descargar btn-bloqueado">🔒 Descargar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Proyecto 02 -->
                <div class="ficha-card">
                    <div class="ficha-inner">
                        <div class="ficha-frente">
                            <div class="frente-header">
                                <span class="badget">Proyecto 02</span>
                                <h3>Sistema BEIMAX</h3>
                            </div>
                            <div class="contenedor-img">
                                <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=500&auto=format&fit=crop" alt="Sistema BEIMAX">
                            </div>
                            <p class="indicador">Ver detalles ➔</p>
                        </div>
                        <div class="ficha-atras">
                            <h3>Sistema BEIMAX</h3>
                            <p class="resumen">Plataforma de monitoreo biomédico en Java (MVC) y MySQL para signos vitales.</p>
                            <div class="acciones-doc">
                                <a href="Imagenes/sistema_beimax.pdf" target="_blank" class="btn-descargar btn-ver">👁️ Visualizar</a>
                                <?php if ($sesion_activa): ?>
                                    <a href="Imagenes/sistema_beimax.pdf" download class="btn-descargar btn-b-descargar">💾 Descargar</a>
                                <?php else: ?>
                                    <a href="index.php" class="btn-descargar btn-bloqueado">🔒 Descargar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Proyecto 03 -->
                <div class="ficha-card">
                    <div class="ficha-inner">
                        <div class="ficha-frente">
                            <div class="frente-header">
                                <span class="badget">Proyecto 03</span>
                                <h3>Análisis UI Instagram</h3>
                            </div>
                            <div class="contenedor-img">
                                <img src="https://images.unsplash.com/photo-1611162617213-7d7a39e9b1d7?w=500&auto=format&fit=crop" alt="Análisis UI Instagram">
                            </div>
                            <p class="indicador">Ver detalles ➔</p>
                        </div>
                        <div class="ficha-atras">
                            <h3>Análisis UI Instagram</h3>
                            <p class="resumen">Reporte de componentes UI en móviles: tipografía, jerarquía, colores y navegación.</p>
                            <div class="acciones-doc">
                                <a href="Imagenes/tipografia_instagram.pdf" target="_blank" class="btn-descargar btn-ver">👁️ Visualizar</a>
                                <?php if ($sesion_activa): ?>
                                    <a href="Imagenes/tipografia_instagram.pdf" download class="btn-descargar btn-b-descargar">💾 Descargar</a>
                                <?php else: ?>
                                    <a href="index.php" class="btn-descargar btn-bloqueado">🔒 Descargar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Proyecto 04 -->
                <div class="ficha-card">
                    <div class="ficha-inner">
                        <div class="ficha-frente">
                            <div class="frente-header">
                                <span class="badget">Proyecto 04</span>
                                <h3>Base de Datos BEIMAX</h3>
                            </div>
                            <div class="contenedor-img">
                                <img src="https://images.unsplash.com/photo-1544383835-bda2bc66a55d?w=500&auto=format&fit=crop" alt="Base de Datos BEIMAX">
                            </div>
                            <p class="indicador">Ver detalles ➔</p>
                        </div>
                        <div class="ficha-atras">
                            <h3>Base de Datos BEIMAX</h3>
                            <p class="resumen">Evidencia integradora BD: modelo de 12 tablas, poblamiento DML, transacciones y consultas.</p>
                            <div class="acciones-doc">
                                <a href="Imagenes/reporte_db.pdf" target="_blank" class="btn-descargar btn-ver">👁️ Visualizar</a>
                                <?php if ($sesion_activa): ?>
                                    <a href="Imagenes/reporte_db.pdf" download class="btn-descargar btn-b-descargar">💾 Descargar</a>
                                <?php else: ?>
                                    <a href="index.php" class="btn-descargar btn-bloqueado">🔒 Descargar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- VISTA 4: HABILIDADES -->
        <section class="vista-pantalla seccion-habilidades Habilidades" id="Habilidades">
            <h2 class="titulo-seccion">Mis <span>Habilidades</span></h2>

            <div class="contenedor-habilidades">
                <div class="columna-tecnicas">
                    <h3>Habilidades Técnicas</h3>
                    
                    <!-- HTML5 -->
                    <div class="item-habilidad-dos">
                        <div class="icono-dos" title="HTML5">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#CB80FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="16 18 22 12 16 6"></polyline>
                                <polyline points="8 6 2 12 8 18"></polyline>
                            </svg>
                        </div>
                        <div class="detalles-habilidad">
                            <div class="info-barra">
                                <span>HTML5</span>
                                <span class="porcentaje-texto">0%</span>
                            </div>
                            <div class="linea-base">
                                <div class="linea-progreso" data-porcentaje="80"></div>
                            </div>
                            <p class="descripcion-dos">Estructura semántica, accesibilidad y diseño responsivo.</p>
                        </div>
                    </div>

                    <!-- JavaScript -->
                    <div class="item-habilidad-dos">
                        <div class="icono-dos" title="JavaScript">
                            <span class="texto-icono-js">JS</span>
                        </div>
                        <div class="detalles-habilidad">
                            <div class="info-barra">
                                <span>JavaScript</span>
                                <span class="porcentaje-texto">0%</span>
                            </div>
                            <div class="linea-base">
                                <div class="linea-progreso" data-porcentaje="82"></div>
                            </div>
                            <p class="descripcion-dos">Manipulación DOM, eventos, animaciones y lógica del cliente.</p>
                        </div>
                    </div>

                    <!-- MySQL -->
                    <div class="item-habilidad-dos">
                        <div class="icono-dos" title="MySQL">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#CB80FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                        </div>
                        <div class="detalles-habilidad">
                            <div class="info-barra">
                                <span>MySQL</span>
                                <span class="porcentaje-texto">0%</span>
                            </div>
                            <div class="linea-base">
                                <div class="linea-progreso" data-porcentaje="90"></div>
                            </div>
                            <p class="descripcion-dos">Modelado de base de datos, consultas óptimas e integridad relacional.</p>
                        </div>
                    </div>
                </div>

                <div class="columna-blandas">
                    <h3>Habilidades Blandas</h3>
                    <ul class="lista-blandas">
                        <li><span class="bullet">💬</span> Comunicación efectiva</li>
                        <li><span class="bullet">🧩</span> Resolución de problemas</li>
                        <li><span class="bullet">🤝</span> Trabajo en equipo</li>
                        <li><span class="bullet">🚀</span> Liderazgo en proyectos</li>
                        <li><span class="bullet">🧠</span> Pensamiento crítico y analítico</li>
                        <li><span class="bullet">⏱️</span> Gestión del tiempo y adaptabilidad</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- VISTA 5: CONTACTO CON PHPMAILER SMTP -->
        <section class="vista-pantalla seccion-contacto" id="Contacto">
            <h2 class="titulo-seccion">Con<span>tacto</span></h2>

            <div class="contenedor-contacto">
                <div class="info-contacto">
                    <h3>Información Directa</h3>
                    
                    <div class="item-info">
                        <span class="icono">📍</span>
                        <p><strong>Domicilio:</strong> La Reforma, Angostura, Sinaloa, México</p>
                    </div>

                    <div class="item-info">
                        <span class="icono">✉️</span>
                        <p><strong>Email:</strong> <a href="mailto:yicelcastro1234@gmail.com">yicelcastro1234@gmail.com</a></p>
                    </div>

                    <div class="item-info">
                        <span class="icono">📞</span>
                        <p><strong>Celular:</strong> +52 6731081468</p>
                    </div>

                    <div class="contenedor-mapa" style="margin-top: 1.5rem;">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d14441.139414271891!2d-108.0583796!3d25.1098679!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x86bb4f1ad55938d1%3A0xb36b350fbf49dbca!2sLa%20Reforma%2C%20Sin.!5e0!3m2!1ses!2smx!4v1700000000000!5m2!1ses!2smx" 
                            width="100%" 
                            height="180" 
                            style="border:0; border-radius: 10px;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                </div>

                <form class="formulario-contacto" action="portafolio.php#Contacto" method="POST">
                    <input type="hidden" name="accion_contacto" value="enviar">

                    <?php if (!empty($mensaje_contacto)): ?>
                        <?php if ($tipo_contacto === 'exito'): ?>
                            <div style="background: rgba(40, 167, 69, 0.2); border: 1px solid #28a745; color: #7dff9b; padding: 0.85rem; border-radius: 8px; font-size: 0.92rem; text-align: center;">
                                ✅ <?php echo htmlspecialchars($mensaje_contacto); ?>
                            </div>
                        <?php else: ?>
                            <div style="background: rgba(217, 83, 79, 0.2); border: 1px solid #d9534f; color: #ff8a8a; padding: 0.85rem; border-radius: 8px; font-size: 0.92rem; text-align: center;">
                                ⚠️ <?php echo htmlspecialchars($mensaje_contacto); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="grupo-campo">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" placeholder="Tu nombre completo" required>
                    </div>

                    <div class="grupo-campo">
                        <label for="email">Correo electrónico</label>
                        <input type="email" id="email" name="email" placeholder="tu@correo.com" required>
                    </div>

                    <div class="grupo-campo">
                        <label for="asunto">Asunto</label>
                        <input type="text" id="asunto" name="asunto" placeholder="Asunto del mensaje" required>
                    </div>

                    <div class="grupo-campo">
                        <label for="mensaje">Mensaje</label>
                        <textarea id="mensaje" name="mensaje" rows="4" placeholder="Escribe tu mensaje aquí..." required></textarea>
                    </div>

                    <button type="submit" class="btn-enviar">Enviar Mensaje</button>
                </form>
            </div>
        </section>

    </div>

    <!-- PIE DE PÁGINA (SOLO VISIBLE EN SOBRE MÍ) -->
    <footer class="footer-principal" style="display: none;">
        <div class="contenedor-footer">
            
            <div class="col-footer col-org">
                <h4>Idalmis Yicel Castro Llanes</h4>
                <p>Ing. en Tecnologías de la Información e Innovación Digital (UPVE).</p>
                <p style="margin-top: 0.5rem;">✉️ <a href="mailto:yicelcastro1234@gmail.com" style="color: #CB80FF; text-decoration: none;">yicelcastro1234@gmail.com</a></p>
                <p class="copyright">© <?php echo date("Y"); ?> Yicel Castro. Todos los derechos reservados.</p>
            </div>

            <div class="col-footer col-enlaces">
                <h4>Enlaces Rápidos</h4>
                <ul class="lista-footer">
                    <li><a href="#Inicio" data-vista="Inicio" onclick="mostrarApartado('Inicio'); return false;">Inicio</a></li>
                    <li><a href="#SobreMi" data-vista="SobreMi" onclick="mostrarApartado('SobreMi'); return false;">Sobre mí</a></li>
                    <li><a href="#Proyectos" data-vista="Proyectos" onclick="mostrarApartado('Proyectos'); return false;">Proyectos</a></li>
                    <li><a href="#Habilidades" data-vista="Habilidades" onclick="mostrarApartado('Habilidades'); return false;">Habilidades</a></li>
                    <li><a href="#Contacto" data-vista="Contacto" onclick="mostrarApartado('Contacto'); return false;">Contacto</a></li>
                </ul>
            </div>

            <div class="col-footer col-redes">
                <h4>Redes Sociales</h4>
                <div class="iconos-redes">
                    <a href="https://wa.me/526731081468" target="_blank" class="circulo-red" title="WhatsApp">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.573-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414-.074-.124-.272-.198-.57-.347z"></path>
                            <path d="M12 2a10 10 0 0 0-8.48 15.3L2 22l4.87-1.48A10 10 0 1 0 12 2z"></path>
                        </svg>
                    </a>
                    <a href="#" target="_blank" class="circulo-red" title="Facebook">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>
                        </svg>
                    </a>
                    <a href="#" target="_blank" class="circulo-red" title="Instagram">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </a>
                </div>
            </div>

        </div>
    </footer>

    <script src="JS/script.js?v=12"></script>
</body>
</html>