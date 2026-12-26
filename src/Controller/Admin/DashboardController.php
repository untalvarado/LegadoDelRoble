<?php

namespace App\Controller\Admin;

use App\Repository\AlbumGaleriaRepository;
use App\Repository\ArticuloBlogRepository;
use App\Repository\BloqueContenidoRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\ElementoMenuRepository;
use App\Repository\FotoGaleriaRepository;
use App\Repository\PedidoRepository;
use App\Repository\SiembraRepository;
use App\Repository\SolicitudEmpresaRepository;
use App\Repository\UserRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ConfiguracionSitioRepository $configuracionRepository,
        private readonly ElementoMenuRepository $menuRepository,
        private readonly BloqueContenidoRepository $bloqueRepository,
        private readonly SiembraRepository $siembraRepository,
        private readonly ArticuloBlogRepository $articuloRepository,
        private readonly AlbumGaleriaRepository $albumRepository,
        private readonly FotoGaleriaRepository $fotoRepository,
        private readonly PedidoRepository $pedidoRepository,
        private readonly SolicitudEmpresaRepository $solicitudEmpresaRepository,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public function index(): Response
    {
        $esquemaDesactualizado = false;
        $impacto = ['totalRobles' => 0, 'totalJornadas' => 0, 'totalMunicipios' => 0];
        $siembrasPendientes = 0;
        $conteos = [
            'total_usuarios' => 0,
            'total_menu' => 0,
            'total_bloques' => 0,
            'total_articulos' => 0,
            'total_albumes' => 0,
            'total_fotos' => 0,
            'total_pedidos' => 0,
            'total_b2b' => 0,
        ];

        try {
            $impacto = $this->siembraRepository->obtenerResumenImpacto();
            $siembrasPendientes = $this->siembraRepository->contarPendientesRevision();
            $conteos = [
                'total_usuarios' => $this->userRepository->count([]),
                'total_menu' => $this->menuRepository->count([]),
                'total_bloques' => $this->bloqueRepository->count([]),
                'total_articulos' => $this->articuloRepository->count([]),
                'total_albumes' => $this->albumRepository->count([]),
                'total_fotos' => $this->fotoRepository->count([]),
                'total_pedidos' => $this->pedidoRepository->count([]),
                'total_b2b' => $this->solicitudEmpresaRepository->count([]),
            ];
        } catch (\Throwable) {
            $esquemaDesactualizado = true;
        }

        $urlSiembrasAdmin = $this->adminUrlGenerator
            ->setController(SiembraCrudController::class)
            ->setAction('index')
            ->generateUrl();

        return $this->render('admin/dashboard.html.twig', [
            ...$conteos,
            'impacto' => $impacto,
            'siembras_pendientes' => $siembrasPendientes,
            'url_siembras_admin' => $urlSiembrasAdmin,
            'esquema_desactualizado' => $esquemaDesactualizado,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        $config = $this->configuracionRepository->obtenerActual();
        $logoUrl = '/' . ltrim($config->getLogoHeaderPublicPath(), '/');
        $faviconUrl = '/' . ltrim($config->getFaviconAdminPublicPath(), '/');

        return Dashboard::new()
            ->setTitle(sprintf(
                '<img src="%s" alt="%s" style="height: 44px; width: auto;">',
                htmlspecialchars($logoUrl, ENT_QUOTES),
                htmlspecialchars($config->getNombreSitio(), ENT_QUOTES),
            ))
            ->setFaviconPath($faviconUrl)
            ->setLocales(['es' => 'Español'])
            ->renderContentMaximized();
    }

    public function configureCrud(): Crud
    {
        return Crud::new()
            ->overrideTemplate('layout', 'admin/layout.html.twig')
            ->setPaginatorPageSize(15);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Panel Principal', 'fa fa-home');

        yield MenuItem::section('Mapa y Galería')->setPermission('ROLE_GESTOR_CAMPO');
        yield MenuItem::linkTo(SiembraCrudController::class, 'Siembras (Mapa)', 'fa fa-seedling')
            ->setPermission('ROLE_GESTOR_CAMPO');
        yield MenuItem::linkTo(AlbumGaleriaCrudController::class, 'Álbumes de Galería', 'fa fa-folder-open')
            ->setPermission('ROLE_GESTOR_CAMPO');
        yield MenuItem::linkTo(FotoGaleriaCrudController::class, 'Fotografías', 'fa fa-images')
            ->setPermission('ROLE_GESTOR_CAMPO');

        yield MenuItem::section('Tienda, Talleres y B2B')->setPermission('ROLE_GESTOR_TIENDA');
        yield MenuItem::linkTo(ProductoCrudController::class, 'Catálogo (Plántulas/Talleres)', 'fa fa-store')
            ->setPermission('ROLE_GESTOR_TIENDA');
        yield MenuItem::linkTo(PedidoCrudController::class, 'Pedidos y Pagos', 'fa fa-receipt')
            ->setPermission('ROLE_GESTOR_TIENDA');
        yield MenuItem::linkTo(SolicitudEmpresaCrudController::class, 'Solicitudes Empresas B2B', 'fa fa-building')
            ->setPermission('ROLE_GESTOR_TIENDA');

        yield MenuItem::section('Editorial y Contenidos')->setPermission('ROLE_EDITOR');
        yield MenuItem::linkTo(PaginaCrudController::class, 'Páginas Personalizadas', 'fa fa-file-lines')
            ->setPermission('ROLE_EDITOR');
        yield MenuItem::linkTo(ArticuloBlogCrudController::class, 'El Diario de Robleton', 'fa fa-pen-nib')
            ->setPermission('ROLE_EDITOR');
        yield MenuItem::linkTo(CategoriaBlogCrudController::class, 'Categorías del Blog', 'fa fa-tags')
            ->setPermission('ROLE_EDITOR');
        yield MenuItem::linkTo(BloqueContenidoCrudController::class, 'Bloques de Contenido', 'fa fa-cubes')
            ->setPermission('ROLE_EDITOR');

        yield MenuItem::section('Configuración y Sistema')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(ConfiguracionSitioCrudController::class, 'Identidad, Redes y Pagos', 'fa fa-palette')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(ElementoMenuCrudController::class, 'Menú y Footer', 'fa fa-bars')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(UserCrudController::class, 'Usuarios y Roles', 'fa fa-users')
            ->setPermission('ROLE_ADMIN');

        yield MenuItem::section('Sitio Público');
        yield MenuItem::linkToRoute('Ver Portada', 'fa fa-leaf', 'app_home');
        yield MenuItem::linkToRoute('Ver Mapa del Legado', 'fa fa-map-location-dot', 'app_mapa');
        yield MenuItem::linkToRoute('El Diario de Robleton', 'fa fa-book-open', 'app_blog');
        yield MenuItem::linkToRoute('Galería de Fotos', 'fa fa-images', 'app_galeria');
        yield MenuItem::linkToRoute('Tienda y Talleres', 'fa fa-store', 'app_tienda');
    }
}
