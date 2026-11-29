# GreenCycle - Vivero Digital Gamificado 

**GreenCycle** es una aplicación web gamificada desarrollada en Laravel para la gestión y cultivo de árboles virtuales. Los usuarios cuidan sus árboles, ganan monedas mediante cosechas y adquieren potentes ítems en la tienda virtual.

---

## Tecnologías y Requisitos

* **Backend:** PHP 8.5 / Laravel 11 (MVC, Eloquent ORM, Sanctum)
* **Base de Datos:** PostgreSQL en Neon (desarrollo y producción) / SQLite (pruebas CI)
* **Servidor de Producción:** Render con FrankenPHP y Docker
* **Frontend:** HTML5, CSS3, JavaScript ES6+ (Fetch API)

---

## Despliegue en Producción

* **URL Pública en Render:** https://greencycle-sprint3.onrender.com
* **Health Check:** https://greencycle-sprint3.onrender.com/up

---

## Credenciales Demo de Evaluación

* **Email:** `test@example.com`
* **Contraseña:** `password`

---

## Instalación y Ejecución Local

1. Clonar el repositorio:  
```  
git clone https://github.com/Zzreik/greencycle-sprint3.git 
cd GreenCycle  
```
2. Instalar dependencias:  
```  
composer install  
npm ci  
```
3. Configurar entorno:  
```  
cp .env.example .env  
php artisan key:generate  
```
4. Ejecutar migraciones y seeders:  
```  
php artisan migrate:fresh --seed  
```
5. Ejecutar la suite de pruebas:  
```  
php artisan test  
```

---

## Equipo de Desarrollo

* **Sebastián Vásquez Navarro**
* **María Jesús Salas Jiménez**