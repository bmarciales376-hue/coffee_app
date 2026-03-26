-- database/cafes_seed.sql

-- Tabla de Fincas (si no existe)
CREATE TABLE IF NOT EXISTS fincas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT,
    nombre VARCHAR(100) NOT NULL,
    municipio VARCHAR(100) NOT NULL,
    vereda VARCHAR(100),
    altitud INT,
    historia TEXT,
    foto_finca VARCHAR(255),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- Tabla de Cafés
CREATE TABLE IF NOT EXISTS cafes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    finca_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    variedad VARCHAR(50),
    proceso VARCHAR(50),
    altitud INT,
    perfil_sensorial JSON,
    notas_cata TEXT,
    descripcion TEXT,
    precio DECIMAL(10,2),
    stock INT DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    imagen VARCHAR(255),
    video_finca VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (finca_id) REFERENCES fincas(id) ON DELETE RESTRICT
);

-- Tabla de Etapas de Trazabilidad
CREATE TABLE IF NOT EXISTS trazabilidad (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cafe_id INT NOT NULL,
    etapa VARCHAR(50) NOT NULL,
    fecha DATE,
    descripcion TEXT,
    responsable VARCHAR(100),
    evidencia VARCHAR(255),
    orden INT DEFAULT 0,
    FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE
);

-- Tabla de Recomendaciones Generadas (para analytics)
CREATE TABLE IF NOT EXISTS recomendaciones_historial (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    preferencias_input JSON,
    cafes_recomendados JSON,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    aceptada BOOLEAN DEFAULT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabla de Valoraciones de Cafés
CREATE TABLE IF NOT EXISTS valoraciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cafe_id INT NOT NULL,
    usuario_id INT NOT NULL,
    puntaje DECIMAL(3,1) NOT NULL CHECK (puntaje BETWEEN 1 AND 10),
    comentario TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE INDEX idx_valoraciones_cafe ON valoraciones(cafe_id);
CREATE INDEX idx_valoraciones_usuario ON valoraciones(usuario_id);

-- Insertar Fincas de prueba
INSERT INTO fincas (id, usuario_id, nombre, municipio, vereda, altitud, historia) VALUES
(1, 2, 'Finca El Mirador', 'Fusagasugá', 'La Rivera', 1850, 'Tradición cafetera de tres generaciones en la región del Sumapaz. Especialistas en café de altura con procesos naturales.'),
(2, 2, 'Hacienda San José', 'Sibaté', 'El Peñón', 1750, 'Finca familiar dedicada al café de especialidad desde 2015. Premiada en múltiples competencias regionales.'),
(3, 2, 'Finca La Esperanza', 'Pasca', 'Alto del Cielo', 1900, 'Café orgánico cultivado bajo sombra de árboles nativos. Procesos honey y lavado tradicional.');

-- Insertar 10 Cafés de prueba con perfiles sensoriales
INSERT INTO cafes (id, finca_id, nombre, variedad, proceso, altitud, perfil_sensorial, notas_cata, descripcion, precio, stock) VALUES
(1, 1, 'Esperanza del Sumapaz', 'Geisha', 'Natural', 1850, 
 '{"acidez": 8, "cuerpo": 6, "dulzor": 9, "amargor": 3, "aroma": 10, "intensidad": 7}',
 'Jazmín, bergamota, maracuyá, miel de abeja, chocolate blanco',
 'Café excepcional de la variedad Geisha con proceso natural de 20 días. Notas florales intensas y acidez cítrica brillante.', 
 28000, 15),

(2, 1, 'Mirador Honey', 'Castillo', 'Honey', 1800,
 '{"acidez": 6, "cuerpo": 8, "dulzor": 8, "amargor": 4, "aroma": 7, "intensidad": 6}',
 'Caramelo, manzana verde, avellana, cacao, canela',
 'Proceso honey controlado que resalta la dulzor natural del Castillo. Cuerpo cremoso y balance perfecto.',
 18000, 25),

(3, 2, 'San José Washed', 'Caturra', 'Lavado', 1750,
 '{"acidez": 7, "cuerpo": 5, "dulzor": 6, "amargor": 5, "aroma": 6, "intensidad": 5}',
 'Limón, panela, almendra, té negro, flores blancas',
 'Clásico caturra lavado con acidez cítrica limpia. Ideal para métodos de filtrado.', 
 15000, 30),

(4, 2, 'Sibaté Natural', 'Colombia', 'Natural', 1780,
 '{"acidez": 5, "cuerpo": 9, "dulzor": 9, "amargor": 3, "aroma": 8, "intensidad": 8}',
 'Frutos rojos, chocolate negro, vino tinto, especias dulces',
 'Fermentación natural prolongada. Intenso y complejo, con notas de frutos maduros.', 
 22000, 12),

(5, 3, 'Esperanza Orgánico', 'Typica', 'Lavado', 1900,
 '{"acidez": 7, "cuerpo": 6, "dulzor": 7, "amargor": 4, "aroma": 7, "intensidad": 6}',
 'Naranja, miel, nuez, jazmín, caramelo',
 'Cultivado orgánicamente a 1900msnm. Balance entre dulzor y acidez, muy versátil.', 
 16000, 20),

(6, 3, 'Cielo Alto', 'Bourbon', 'Honey', 1920,
 '{"acidez": 8, "cuerpo": 7, "dulzor": 8, "amargor": 3, "aroma": 9, "intensidad": 7}',
 'Durazno, miel de caña, vainilla, cereza, chocolate',
 'Bourbon honey con dulzor frutal pronunciado. Excelente para espresso.', 
 24000, 18),

(7, 1, 'Atardecer', 'Castillo', 'Lavado', 1820,
 '{"acidez": 5, "cuerpo": 7, "dulzor": 6, "amargor": 6, "aroma": 6, "intensidad": 6}',
 'Cacao, avellana, caramelo, naranja seca, nuez moscada',
 'Perfil clásico colombiano. Chocolate y nueces con acidez moderada.', 
 14000, 35),

(8, 2, 'Reserva San José', 'Geisha', 'Lavado', 1760,
 '{"acidez": 9, "cuerpo": 5, "dulzor": 8, "amargor": 2, "aroma": 10, "intensidad": 5}',
 'Jazmín, lima, miel de acacia, durazno blanco, té verde',
 'Geisha lavada con elegancia floral excepcional. Acidez brillante y limpia.', 
 32000, 8),

(9, 3, 'Pasca Especial', 'Caturra', 'Natural', 1880,
 '{"acidez": 6, "cuerpo": 8, "dulzor": 9, "amargor": 4, "aroma": 8, "intensidad": 7}',
 'Mora, higo, chocolate con leche, albaricoque, canela',
 'Natural anaeróbico de 48 horas. Intensidad frutal concentrada.', 
 26000, 10),

(10, 1, 'Mañana de Verano', 'Colombia', 'Honey', 1840,
 '{"acidez": 7, "cuerpo": 6, "dulzor": 7, "amargor": 4, "aroma": 7, "intensidad": 6}',
 'Mandarina, panela, almendra tostada, vainilla, flores de azahar',
 'Honey de fermentación corta. Fresco y dulce, perfecto para V60.', 
 17000, 22);

-- Insertar trazabilidad para cada café
INSERT INTO trazabilidad (cafe_id, etapa, fecha, descripcion, responsable, orden) VALUES
(1, 'cosecha', '2025-10-15', 'Recolección manual de cerezas maduras en punto óptimo', 'Juan Pérez', 1),
(1, 'procesamiento', '2025-10-16', 'Fermentación natural por 20 días en camas africanas', 'María Gómez', 2),
(1, 'tostion', '2025-12-01', 'Tostión medio-claro en Probat. Perfil de acidez brillante', 'Carlos Tostador', 3),
(1, 'servicio', '2025-12-05', 'Empaque en grano entero con fecha de tueste', 'Equipo Fusagasugá', 4);

-- Índices adicionales
CREATE INDEX idx_cafes_finca ON cafes(finca_id);
CREATE INDEX idx_cafes_activo ON cafes(activo);
CREATE INDEX idx_cafes_precio ON cafes(precio);
CREATE INDEX idx_trazabilidad_cafe ON trazabilidad(cafe_id);

-- ============================================================
-- historia_y_trazabilidad.sql
-- Ejecutar DESPUÉS de cafes_seed.sql
-- Agrega: historia_caficultor (120+ palabras), audio_url,
-- y trazabilidad completa para los 10 cafés
-- ============================================================

USE coffee_database;

-- ============================================================
-- 1. NUEVAS COLUMNAS EN TABLA CAFES
-- ============================================================
ALTER TABLE cafes
  ADD COLUMN IF NOT EXISTS historia_caficultor TEXT AFTER descripcion,
  ADD COLUMN IF NOT EXISTS audio_url VARCHAR(255) AFTER historia_caficultor;

-- ============================================================
-- 2. HISTORIAS DEL CAFICULTOR (mínimo 120 palabras cada una)
-- ============================================================

-- Café 1: Esperanza del Sumapaz (Geisha Natural)
UPDATE cafes SET historia_caficultor = 
'Don Hernando Pérez lleva más de cuarenta años cultivando café en las estribaciones del Parque Natural del Sumapaz, una región que sus abuelos escogieron por la fertilidad única de sus suelos volcánicos. Desde niño aprendió a leer el cielo y la tierra: cuándo llover, cuándo cosechar, cuándo dejar reposar el fruto en las ramas hasta que la cereza alcanzara ese rojo encendido que solo él reconocía. Cuando llegaron las primeras plantas de Geisha al municipio, don Hernando fue de los pocos que apostó por ellas, convencido de que la altitud de su finca —casi mil novecientos metros sobre el mar— era el terreno ideal para esa variedad caprichosa. Hoy, dos décadas después, su Geisha Natural es reconocida en toda la región como una de las más elegantes del departamento, con ese perfume a jazmín que inunda el patio de beneficio en época de procesamiento. Cada lote es pequeño, cuidado a mano, y contiene décadas de aprendizaje y amor por el oficio.'
WHERE id = 1;

-- Café 2: Mirador Honey (Castillo Honey)
UPDATE cafes SET historia_caficultor = 
'La historia de doña Carmen Lizcano con el café honey comenzó casi por accidente. Después de una temporada de lluvias que dañó parte de la cosecha y obligó a cambiar el proceso de beneficio, decidió dejar secar las cerezas con su mucílago intacto sobre camas africanas. El resultado fue tan sorprendente —un cuerpo cremoso que nunca antes había logrado con el lavado tradicional— que desde entonces no ha vuelto atrás. Finca El Mirador lleva el nombre del cerro desde el que, en días despejados, se divisa toda la sabana de Bogotá. Tiene doce hectáreas en producción, de las cuales seis están dedicadas exclusivamente a la variedad Castillo, escogida por su resistencia a la roya sin sacrificar calidad en taza. Doña Carmen trabaja junto a sus hijos y cada año recibe estudiantes de agronomía que vienen a aprender su técnica de honey controlado. El secreto, dice ella, es la paciencia: no apresurarse durante el secado y voltear los granos cuatro veces al día sin excepción.'
WHERE id = 2;

-- Café 3: San José Washed (Caturra Lavado)
UPDATE cafes SET historia_caficultor = 
'La Hacienda San José fue fundada en 1987 por el ingeniero agrónomo Rodrigo Muñoz, quien dejó la ciudad para cumplir el sueño familiar de tener un cafetal propio en las laderas del municipio de Sibaté. Lo que empezó como un proyecto de retiro se convirtió en una empresa de especialidad premiada en el Concurso Regional de Cafés de Cundinamarca en tres ocasiones consecutivas. La variedad Caturra que cultiva Rodrigo proviene de material genético seleccionado durante veinte años, con plantas madres que producen cerezas de calibre uniforme y maduración homogénea. El proceso lavado que emplea es de los más rigurosos de la zona: despulpado el mismo día de cosecha, fermentación en tanques de cemento durante dieciséis horas a temperatura controlada, y lavado en canal con agua limpia de la quebrada que nace en el bosque de la finca. El resultado es una taza limpia, brillante, con acidez cítrica definida que es perfecta para métodos de filtrado como el V60 o la Chemex. Rodrigo cree que la honestidad del proceso lavado es el reflejo del alma del caficultor.'
WHERE id = 3;

-- Café 4: Sibaté Natural (Colombia Natural)
UPDATE cafes SET historia_caficultor = 
'Cuando los hermanos Bernal heredaron las tierras de su padre en el municipio de Sibaté, el café era apenas una actividad secundaria. La finca vivía principalmente del ganado y los cultivos de papa. Fue Carlos Bernal, el menor de los tres, quien convenció a sus hermanos de apostar por el café de especialidad después de asistir a una feria en Bogotá donde vio la diferencia de precio entre el café commodity y el café de origen. Pasaron dos años transformando la finca: cambiaron el beneficiadero, instalaron camas africanas, construyeron un pequeño laboratorio de catación y comenzaron a experimentar con fermentaciones naturales prolongadas. La variedad Colombia, resistente y productiva, fue su elección estratégica para empezar. Hoy, su Sibaté Natural fermenta durante cincuenta y dos horas en cajones de madera antes de pasar a las camas de secado, donde permanece entre veinte y veinticinco días dependiendo del clima. El resultado es un café de cuerpo denso, intenso en frutos rojos y con un final largo que recuerda al vino tinto. Los hermanos Bernal están orgullosos de haber demostrado que la variedad Colombia puede producir tazas de primer nivel cuando el proceso acompaña.'
WHERE id = 4;

-- Café 5: Esperanza Orgánico (Typica Lavado)
UPDATE cafes SET historia_caficultor = 
'La Finca La Esperanza es hoy el sueño hecho realidad de la bióloga Sandra Torres, quien decidió hace quince años que quería cultivar café sin agroquímicos en las alturas del municipio de Pasca. Lo que al principio fue visto con escepticismo por los vecinos caficultores se fue convirtiendo poco a poco en referente de producción orgánica en el departamento. Sandra aplica principios de agroforestería: las matas de café crecen bajo la sombra de guamos, cítricos y árboles nativos que regulan la temperatura, conservan la humedad del suelo y sirven de refugio para la fauna local. Los abonos los prepara en la misma finca con compostaje de pulpa de café y residuos vegetales. La variedad Typica que cultiva es una de las más antiguas del mundo, delicada y sensible, pero con una complejidad aromática que pocas variedades pueden igualar. A 1900 metros sobre el nivel del mar, su Typica madura lentamente y desarrolla azúcares que se traducen en una dulzor natural excepcional en taza. Sandra recibió la certificación orgánica del Sello Verde Colombia en 2019 y desde entonces exporta parte de su producción a Suecia y Dinamarca.'
WHERE id = 5;

-- Café 6: Cielo Alto (Bourbon Honey)
UPDATE cafes SET historia_caficultor = 
'El nombre Cielo Alto no es una metáfora sino una descripción literal: la parcela donde crece este Bourbon está a 1920 metros sobre el nivel del mar, en el límite superior donde el café todavía puede producir con calidad en la región de Pasca. Mario Cifuentes llegó a esa tierra hace doce años buscando exactamente eso —una altitud extrema donde el frío nocturno ralentizara la maduración de las cerezas y concentrara los azúcares al máximo. La variedad Bourbon fue su apuesta consciente: es una variedad más difícil de manejar que el Castillo o el Caturra, más susceptible a enfermedades y con rendimientos menores por planta, pero Mario asegura que ninguna otra variedad le da ese durazno maduro y esa vainilla profunda que reconoce en su taza. El proceso honey de Cielo Alto deja exactamente el cuarenta por ciento del mucílago sobre el grano, un punto que Mario llena con años de observación y que varía según la temperatura y humedad de cada cosecha. Las camas africanas de la finca están construidas con madera de pino que Mario plantó él mismo hace una década. Recibir visitantes y compartir una taza mientras explica su trabajo es, dice, la mayor satisfacción de ser caficultor.'
WHERE id = 6;

-- Café 7: Atardecer (Castillo Lavado)
UPDATE cafes SET historia_caficultor = 
'Pocas fincas en Fusagasugá representan tan fielmente la tradición cafetera colombiana como El Mirador, donde don Hernando y su familia cultivan Castillo lavado siguiendo los pasos que el propio Cenicafé enseñó en los años noventa. El café Atardecer recibe ese nombre porque la familia acostumbra a revisar las camas de secado justamente al final de la tarde, cuando la luz dorada del sol poniente les da una tonalidad especial a los granos. Don Hernando considera que el Castillo lavado es la expresión más honesta del terroir de Fusagasugá: sin los artificios del honey o el natural, el café muestra exactamente lo que la tierra y la altitud ofrecen, sin más. El proceso es impecablemente tradicional: cosecha selectiva de cerezas rojas únicamente, despulpe el mismo día, fermentación en tanques de madera por catorce horas, lavado en tres aguas y secado solar por dieciocho días. El resultado es ese sabor que muchos colombianos reconocen como el café de siempre: chocolate, avellana, caramelo y una acidez moderada que lo hace perfecto para espresso o para tinto. Para don Hernando, mantener viva esa tradición es su forma de honrar a sus padres y abuelos.'
WHERE id = 7;

-- Café 8: Reserva San José (Geisha Lavado)
UPDATE cafes SET historia_caficultor = 
'La Reserva San José es el lote más especial de la Hacienda San José: apenas dos hectáreas plantadas con Geisha traída de Panamá, cultivadas con el mismo rigor académico que el ingeniero Rodrigo Muñoz aplica a toda su finca pero con una atención adicional que solo se justifica cuando el potencial de la planta es tan alto. Rodrigo tardó cuatro años en producir su primer lote comercial de Geisha lavada, tiempo que usó para afinar cada variable del proceso: densidad de siembra, altura de poda, altura de sombrío, temperatura de fermentación, velocidad de secado. Cada uno de esos parámetros fue ajustado con la disciplina de un científico y la sensibilidad de un caficultor apasionado. La Geisha lavada de San José tiene una acidez tan brillante y limpia que quienes la cataban por primera vez preguntaban si realmente era café. Esas notas de lima, jazmín y miel de acacia son el resultado de años de trabajo meticuloso en alturas cercanas a los 1760 metros, donde las noches frescas del altiplano permiten que los aromas se desarrollen sin perder la delicadeza. Rodrigo reserva este lote para sus mejores clientes y para competencias nacionales donde su finca ha cosechado reconocimientos.'
WHERE id = 8;

-- Café 9: Pasca Especial (Caturra Natural Anaeróbico)
UPDATE cafes SET historia_caficultor = 
'La joven caficultora Valentina Ríos llegó a la finca familiar de Pasca con una idea que su padre consideró extravagante: meter las cerezas recién cosechadas en tanques herméticos y dejarlas fermentar sin oxígeno durante cuarenta y ocho horas antes del secado. El proceso anaeróbico era casi desconocido en la región cuando Valentina lo propuso en 2021 después de asistir a un seminario de fermentaciones especiales en el Sena de Bogotá. Su padre le dio una parcela pequeña para experimentar sin arriesgar la producción principal. Los resultados del primer lote fueron tan intensos y afrutados que los catadores que lo probaron pidieron más de inmediato. Hoy, Pasca Especial es el café más solicitado de la finca: una Caturra sometida a fermentación anaeróbica de cuarenta y ocho horas que produce sabores de mora, higo y albaricoque que parecen imposibles en un café. Valentina lleva un diario detallado de cada lote donde registra temperatura del tanque, pH del líquido de fermentación, densidad de cerezas y tiempo exacto de sellado. Esa disciplina científica, combinada con la intuición que heredó de su padre, es lo que hace de su café un producto único. A sus veintiocho años, Valentina ya forma parte del equipo de jueces del concurso local de catadores.'
WHERE id = 9;

-- Café 10: Mañana de Verano (Colombia Honey)
UPDATE cafes SET historia_caficultor = 
'El café Mañana de Verano evoca exactamente lo que su nombre promete: la frescura fragante de un amanecer soleado en la finca El Mirador de Fusagasugá, cuando la niebla del Sumapaz se levanta lentamente sobre los cafetales y el aire huele a mandarina y flores de azahar. Don Hernando Pérez desarrolló esta variedad Colombia con proceso honey después de años de observar que sus clientes más jóvenes buscaban cafés más dulces y frutales sin la intensidad abrumadora de un natural prolongado. El honey de fermentación corta —apenas treinta y seis horas con el cuarenta por ciento de mucílago— logra ese equilibrio perfecto: más dulzura y complejidad que un lavado, pero sin la pesadez fermentativa de un natural completo. La Colombia como variedad sorprende aquí: su reputación de café robusto y sin personalidad definida queda completamente desmentida cuando se trabaja en alturas superiores a los 1800 metros y con procesos que resaltan su potencial aromático. Don Hernando está convencido de que la Colombia mal trabajada es commodity, pero la Colombia bien cultivada y procesada compite con cualquier variedad del mundo. Mañana de Verano es su argumento más persuasivo para demostrarlo cada temporada. Este café ha ganado tres menciones de honor en concursos departamentales y es el favorito de los baristas locales para preparar en V60.'
WHERE id = 10;

-- ============================================================
-- 3. TRAZABILIDAD COMPLETA PARA LOS 10 CAFÉS
-- (Café 1 ya existe, agregar 2-10)
-- ============================================================

INSERT INTO trazabilidad (cafe_id, etapa, fecha, descripcion, responsable, orden) VALUES

-- Café 2: Mirador Honey
(2, 'cosecha',        '2025-10-10', 'Recolección manual selectiva de cerezas en óptimo de madurez. Densidad flotación 1.08 g/ml.', 'Doña Carmen Lizcano', 1),
(2, 'procesamiento',  '2025-10-11', 'Despulpe parcial honey: retención del 40% de mucílago. Camas africanas por 22 días con volteo 4 veces/día.', 'Familia Lizcano', 2),
(2, 'tostion',        '2025-11-25', 'Tostión media en Loring 15 kg. Perfil 11 min, temperatura pico 200°C. Development 21%.', 'Tostador Josué Mora', 3),
(2, 'taza',           '2025-11-28', 'Empaque en bolsa con válvula desgasificadora. Presentación 250g grano entero. Etiquetado origen y proceso.', 'Equipo Empaque Mirador', 4),

-- Café 3: San José Washed
(3, 'cosecha',        '2025-10-18', 'Cosecha selectiva de cerezas rojas. Solo se acepta punto de brix mayor a 22. Capacidad: 800 kg cereza/día.', 'Rodrigo Muñoz', 1),
(3, 'procesamiento',  '2025-10-18', 'Despulpe el mismo día. Fermentación en tanques de cemento 16 horas a 18°C. Lavado en canal tres aguas.', 'Equipo Beneficio San José', 2),
(3, 'tostion',        '2025-12-02', 'Tostión medio-claro perfil suave 10.5 min. Temperatura de entrada 200°C, salida 196°C. Ratio agua 6.5.', 'Carlos Torres, maestro tostador', 3),
(3, 'taza',           '2025-12-05', 'Evaluación cupping SCA: puntaje 85.5. Notas limón, panela, almendra confirmadas. Listo para despacho.', 'Laboratorio Calidad Hacienda', 4),

-- Café 4: Sibaté Natural
(4, 'cosecha',        '2025-10-05', 'Cosecha nocturna para evitar calor del día. Selección manual de cerezas en punto sobremadurez controlada.', 'Carlos Bernal y equipo', 1),
(4, 'procesamiento',  '2025-10-06', 'Fermentación natural en cajones de madera 52 horas. Humedad relativa controlada 75%. Volteo cada 8 horas.', 'Luis Bernal, proceso', 2),
(4, 'tostion',        '2025-12-08', 'Tostión oscura media 12 min. Perfil para resaltar frutos rojos y cuerpo denso. Crack secundario monitoreado.', 'Rubén Castro, tostador', 3),
(4, 'taza',           '2025-12-12', 'Cupping panel 5 catadores. Puntaje 86.25. Vino tinto y chocolate negro dominantes. Empaque y envío.', 'Equipo Calidad Sibaté', 4),

-- Café 5: Esperanza Orgánico
(5, 'cosecha',        '2025-09-28', 'Cosecha manual bajo sombra de guamos. Solo cerezas completamente rojas. Ningún uso de agroquímicos en todo el proceso.', 'Sandra Torres', 1),
(5, 'procesamiento',  '2025-09-29', 'Lavado tradicional. Fermentación 18 horas con agua de la quebrada La Chorrera. Secado solar 20 días en camas elevadas.', 'Equipo Finca La Esperanza', 2),
(5, 'tostion',        '2025-11-15', 'Tostión medio-claro perfil orgánico 10 min. Temperatura controlada para respetar acidez natural del Typica.', 'María Ospina, tostadora certificada', 3),
(5, 'taza',           '2025-11-18', 'Certificación Sello Verde Colombia verificada. Cupping 84.75. Naranja, miel y jazmín presentes. Exportación aprobada.', 'Sandra Torres y lab externo', 4),

-- Café 6: Cielo Alto
(6, 'cosecha',        '2025-10-22', 'Cosecha a 1920 msnm. Las cerezas maduran 30% más lento que en tierras bajas. Solo cerezas rojas con brix > 24.', 'Mario Cifuentes', 1),
(6, 'procesamiento',  '2025-10-23', 'Honey controlado 40% mucílago. Secado en camas africanas dobles 28 días. Temperatura nocturna 8°C registrada.', 'Finca Cielo Alto', 2),
(6, 'tostion',        '2025-12-14', 'Tostión media especial para espresso. Perfil 11.5 min resaltando dulzor del Bourbon. Development ratio 20%.', 'Andrés Salcedo, tostador de especialidad', 3),
(6, 'taza',           '2025-12-18', 'Cupping 87.5 puntos. Durazno, vainilla y cereza confirmados por panel de cuatro catadores. Top lot certificado.', 'Laboratorio Central Cundinamarca', 4),

-- Café 7: Atardecer
(7, 'cosecha',        '2025-10-12', 'Cosecha tradicional selectiva. Sólo cerezas rojas y pintones maduros. Canastos de 25 kg por recolector.', 'Don Hernando Pérez e hijos', 1),
(7, 'procesamiento',  '2025-10-12', 'Despulpe mecánico el mismo día. Fermentación en tanques de madera 14 horas. Lavado en tres aguas sucesivas.', 'Beneficiadero El Mirador', 2),
(7, 'tostion',        '2025-11-28', 'Tostión media clásica colombiana 10.5 min. Perfil chocolate y nueces. Temperatura final 195°C. Enfriado inmediato.', 'Don Jaime Ruiz, tostador regional', 3),
(7, 'taza',           '2025-12-01', 'Evaluación organoléptica tradicional. Cacao, avellana y naranja seca presentes. Embolsado y etiquetado final.', 'Finca El Mirador, control calidad', 4),

-- Café 8: Reserva San José
(8, 'cosecha',        '2025-10-30', 'Cosecha de lote reserva 2 hectáreas Geisha. Recolección a mano con selección visual doble. Rendimiento 600 kg cereza total.', 'Rodrigo Muñoz, personal selecto', 1),
(8, 'procesamiento',  '2025-10-30', 'Despulpe el mismo día. Fermentación en tanques inox 20 horas a 16°C. Tres lavados. Secado solar + mecánico 25 días.', 'Laboratorio Finca San José', 2),
(8, 'tostion',        '2025-12-16', 'Tostión ligera perfil floral 9.5 min para preservar aromas Geisha. Temperatura pico 188°C. Development 18%.', 'Camila Vargas, Q-Grader certificada', 3),
(8, 'taza',           '2025-12-20', 'Cupping Q-Grader 89.25 puntos. Jazmín, lima y miel acacia destacados. Lote reserva aprobado para exportación premium.', 'Hacienda San José + Q-Grader externo', 4),

-- Café 9: Pasca Especial
(9, 'cosecha',        '2025-10-08', 'Cosecha nocturna Caturra en punto óptimo. Selección por flotación densimétrica. Solo cerezas de alta densidad.', 'Valentina Ríos', 1),
(9, 'procesamiento',  '2025-10-09', 'Proceso anaeróbico 48 horas en tanques herméticos sellados. pH monitoreado cada 6 horas. Temperatura 22°C constante.', 'Valentina Ríos, investigadora proceso', 2),
(9, 'tostion',        '2025-12-10', 'Tostión media especial para anaeróbico 11 min. Temperatura controlada para no destruir compuestos fermentativos.', 'Julián Cardona, tostador especializado', 3),
(9, 'taza',           '2025-12-14', 'Cupping panel experto 88.0 pts. Mora, higo y albaricoque confirman perfil único. Premio revelación feria local 2025.', 'Valentina Ríos y panel catadores Pasca', 4),

-- Café 10: Mañana de Verano
(10, 'cosecha',       '2025-10-14', 'Cosecha madrugada para aprovechar temperaturas bajas. Cerezas Colombia rojas con punto brix 23. Sin cerezas verdes.', 'Don Hernando Pérez', 1),
(10, 'procesamiento', '2025-10-15', 'Honey fermentación corta 36 horas con 40% mucílago. Secado camas africanas 21 días en zona soleada de la finca.', 'Familia Pérez, equipo beneficio', 2),
(10, 'tostion',       '2025-11-30', 'Tostión media 11 min perfil dulce-frutal. Temperatura 198°C. Aroma a mandarina y flores detectado en sala.', 'Don Jaime Ruiz, tostador regional', 3),
(10, 'taza',          '2025-12-03', 'Cupping final 85.75 pts. Mandarina, panela y almendra tostada presentes. Favorito baristas locales. Empaque 250g molido/grano.', 'Equipo El Mirador + invitados baristas', 4);

-- ============================================================
-- tablas_faltantes.sql
-- Ejecutar DESPUÉS de schema.sql y cafes_seed.sql
-- Crea: pedidos, valoraciones
-- con datos de prueba para que los dashboards funcionen
-- ============================================================

USE coffee_database;

-- ============================================================
-- TABLA PEDIDOS
-- ============================================================
CREATE TABLE IF NOT EXISTS pedidos (
    id            INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id    INT NOT NULL,
    cafe_id       INT NOT NULL,
    estado        ENUM('pendiente','en_proceso','completado','cancelado') DEFAULT 'pendiente',
    notas         TEXT,
    metodo_preparacion VARCHAR(50),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (cafe_id)    REFERENCES cafes(id)    ON DELETE RESTRICT
)

-- ============================================================
-- TABLA VALORACIONES
-- ============================================================
CREATE TABLE IF NOT EXISTS valoraciones (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id  INT NOT NULL,
    cafe_id     INT NOT NULL,
    puntaje     TINYINT NOT NULL CHECK (puntaje BETWEEN 1 AND 10),
    comentario  TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuario_cafe (usuario_id, cafe_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (cafe_id)    REFERENCES cafes(id)    ON DELETE CASCADE
);

-- ============================================================
-- ÍNDICES
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_pedidos_usuario  ON pedidos(usuario_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_cafe     ON pedidos(cafe_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_estado   ON pedidos(estado);
CREATE INDEX IF NOT EXISTS idx_pedidos_fecha    ON pedidos(created_at);
CREATE INDEX IF NOT EXISTS idx_val_cafe         ON valoraciones(cafe_id);
CREATE INDEX IF NOT EXISTS idx_val_usuario      ON valoraciones(usuario_id);

-- ============================================================
-- DATOS DE PRUEBA — PEDIDOS
-- (usuario_id 4 = cliente Juan, cafes 1-10)
-- ============================================================
INSERT INTO pedidos (usuario_id, cafe_id, estado, metodo_preparacion, created_at) VALUES
(4, 1,  'completado',  'v60',        NOW() - INTERVAL 30 DAY),
(4, 3,  'completado',  'espresso',   NOW() - INTERVAL 25 DAY),
(4, 6,  'completado',  'chemex',     NOW() - INTERVAL 20 DAY),
(4, 2,  'completado',  'v60',        NOW() - INTERVAL 15 DAY),
(4, 8,  'completado',  'espresso',   NOW() - INTERVAL 10 DAY),
(4, 5,  'completado',  'aeropress',  NOW() - INTERVAL 7  DAY),
(4, 9,  'completado',  'v60',        NOW() - INTERVAL 5  DAY),
(4, 4,  'completado',  'prensa',     NOW() - INTERVAL 3  DAY),
(4, 7,  'pendiente',   'espresso',   NOW() - INTERVAL 1  HOUR),
(4, 10, 'en_proceso',  'v60',        NOW() - INTERVAL 30 MINUTE);

-- ============================================================
-- DATOS DE PRUEBA — VALORACIONES
-- ============================================================
INSERT INTO valoraciones (usuario_id, cafe_id, puntaje, comentario, created_at) VALUES
(4, 1, 9,  'Increíble perfil floral, notas de jazmín muy presentes. El mejor Geisha que he probado.',  NOW() - INTERVAL 29 DAY),
(4, 3, 7,  'Acidez limpia y agradable. Ideal para filtrado, muy consistente en taza.',                  NOW() - INTERVAL 24 DAY),
(4, 6, 8,  'La vainilla y el durazno son muy notorios. Excelente para espresso largo.',                 NOW() - INTERVAL 19 DAY),
(4, 2, 8,  'Cuerpo cremoso y caramelo bien definido. Me gustó mucho el proceso honey.',                 NOW() - INTERVAL 14 DAY),
(4, 8, 10, 'El mejor café que he tomado. Floral, limpio y con una acidez que no cansa.',                NOW() - INTERVAL 9  DAY),
(4, 5, 7,  'Café orgánico equilibrado. Se nota la diferencia del cultivo bajo sombra.',                 NOW() - INTERVAL 6  DAY),
(4, 9, 9,  'La fermentación anaeróbica da unos frutos rojos intensísimos. Muy especial.',               NOW() - INTERVAL 4  DAY);
