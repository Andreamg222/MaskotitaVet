<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maskotita Vet - Clínica Veterinaria y Estética</title>
    <link rel="stylesheet" href="vista/estilos/index.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <header class="encabezado">
        <div class="logo">
            <img src="vista/Imagenes/logo.png" alt="Maskotita Vet">
            <h1>Maskotita Vet</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php" class="active"><i class="fa-solid fa-house"></i> Inicio</a></li>
                <li><a href="vista/paginas/login.php"><i class="fa-solid fa-sign-in-alt"></i> Acceder al Sistema</a></li>
                <li><a href="#servicios"><i class="fa-solid fa-stethoscope"></i> Servicios</a></li>
                <li><a href="#contacto"><i class="fa-solid fa-phone"></i> Contacto</a></li>
            </ul>
        </nav>
    </header>

    <div class="banner">
        <img src="vista/Imagenes/banner3.jpg" alt="Banner Maskotita Vet" class="banner-img">
        <div class="banner-text">
            <h2>Cuidamos a tus mascotas con amor y profesionalismo</h2>
            <p>Servicios veterinarios y estética de calidad en Ciudad Nezahualcóyotl</p>
            <a href="vista/paginas/login.php" class="btn btn-primary">Acceder al Sistema</a>
        </div>
    </div>

    <section class="servicios" id="servicios">
        <div class="titulo">
            <h1>Nuestros Servicios</h1>
            <p>Ofrecemos atención integral para tu mascota</p>
        </div>

        <div class="servicios-grid">
            <div class="servicio-card">
                <i class="fas fa-stethoscope"></i>
                <h3>Consultas Médicas</h3>
                <p>Atención veterinaria especializada para diagnóstico y tratamiento</p>
            </div>
            
            <div class="servicio-card">
                <i class="fas fa-syringe"></i>
                <h3>Vacunación</h3>
                <p>Esquemas completos de vacunación para todas las edades</p>
            </div>
            
            <div class="servicio-card">
                <i class="fas fa-cut"></i>
                <h3>Estética</h3>
                <p>Baño, corte de pelo, limpieza dental y más servicios de belleza</p>
            </div>
            
            <div class="servicio-card">
                <i class="fas fa-hospital"></i>
                <h3>Hospitalización</h3>
                <p>Cuidado intensivo y monitoreo 24/7 para casos graves</p>
            </div>
            
            <div class="servicio-card">
                <i class="fas fa-paw"></i>
                <h3>Cirugías</h3>
                <p>Procedimientos quirúrgicos con equipos de última generación</p>
            </div>
            
            <div class="servicio-card">
                <i class="fas fa-pills"></i>
                <h3>Farmacia</h3>
                <p>Medicamentos y productos especializados para mascotas</p>
            </div>
        </div>
    </section>

    <section class="info-clinica">
        <div class="info-content">
            <div class="info-text">
                <h2>Maskotita Veterinaria</h2>
                <p>Somos una clínica veterinaria comprometida con el bienestar de tus mascotas. Contamos con personal calificado y tecnología de punta para ofrecer el mejor servicio.</p>
                
                <div class="info-details">
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h4>Horario de Atención</h4>
                            <p>Lunes a Viernes: 9:00 AM - 7:00 PM</p>
                            <p>Sábados: 9:00 AM - 2:00 PM</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Ubicación</h4>
                            <p>Manuel Bernal 12, entre calle Mario y Víctor, Pavon, 57610 Cdad. Nezahualcóyotl, Méx.</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h4>Contacto</h4>
                            <p>Tel: (55) 5213 - 5395</p>
                            <p>Facebook: <a href="https://www.facebook.com/share/17bwAWTctj/?mibextid=wwXIfr">Maskotita Vet </a></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="info-image">
                <img src="vista/Imagenes/clinica-veterinaria.jpg" alt="Nuestra Clínica">
            </div>
        </div>
    </section>

    <footer class="footer" id="contacto">
        <div class="footer-content">
            <div class="footer-columna">
                <img src="vista/Imagenes/LogoBN.png" alt="Maskotita Vet" class="footer-logo">
                <h3>Maskotita Veterinaria</h3>
                <p>Clínica Veterinaria y Estética</p>
            </div>

            <div class="footer-columna">
                <h3>Contacto</h3>
                <ul>
                    <li><i class="fas fa-phone"></i> (55) 5213 - 5395</li>
                    <li><i class="fab fa-facebook"></i> Facebook: <a href="https://www.facebook.com/share/17bwAWTctj/?mibextid=wwXIfr">Maskotita Vet </a></li>
                    <li><i class="fas fa-map-marker-alt"></i> Manuel Bernal 12, entre calle Mario y Víctor, Pavon, 57610 Cdad. Nezahualcóyotl, Méx.</li>
                </ul>
            </div>

            <div class="footer-columna">
                <h3>Enlaces Rápidos</h3>
                <ul>
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="vista/paginas/login.php">Sistema de Gestión</a></li>
                    <li><a href="#servicios">Servicios</a></li>
                </ul>
            </div>

        
        <div class="footer-bottom">
            <p>&copy; 2025 Maskotita Vet. Todos los derechos reservados.</p>
        </div>
    </footer>
</body>
</html>