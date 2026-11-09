<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\AvaGuideController;
use App\Controllers\CalendarController;
use App\Controllers\ContactController;
use App\Controllers\FaqController;
use App\Controllers\ManualsController;
use App\Controllers\NivelamentoController;
use App\Controllers\PageController;
use App\Controllers\SobreController;
use App\Controllers\MediaController;

$router = new Router();

// Páginas públicas
$router->any('/',             HomeController::class);
$router->any('/ava-guide',    AvaGuideController::class);
$router->any('/calendar',     CalendarController::class);
$router->any('/contact',      ContactController::class);
$router->any('/faq',          FaqController::class);
$router->any('/manuals',      ManualsController::class);
$router->any('/nivelamento',  NivelamentoController::class);
$router->any('/page',         PageController::class, 'show');
$router->any('/sobre',        SobreController::class);

// Handlers de mídia e arquivos
$router->get('/image',             MediaController::class, 'image');
$router->get('/site-image',        MediaController::class, 'siteImage');
$router->get('/news-image',        MediaController::class, 'newsImage');
$router->get('/contact-image',     MediaController::class, 'contactImage');
$router->get('/modality-image',    MediaController::class, 'modalityImage');
$router->get('/nivelamento-image', MediaController::class, 'nivelamentoImage');
$router->get('/tutor-photo',       MediaController::class, 'tutorPhoto');
$router->get('/file',              MediaController::class, 'file');
$router->get('/favicon.ico',       MediaController::class, 'favicon');
$router->get('/custom-style',      MediaController::class, 'customStyle');

$router->dispatch();
