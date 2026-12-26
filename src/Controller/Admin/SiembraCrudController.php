<?php

namespace App\Controller\Admin;

use App\Entity\Siembra;
use App\Service\GoogleMapsUrlResolver;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Siembra>
 */
#[IsGranted('ROLE_GESTOR_CAMPO')]
class SiembraCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly GoogleMapsUrlResolver $mapsResolver,
        private readonly ImageOptimizer $imageOptimizer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Siembra::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Siembra')
            ->setEntityLabelInPlural('Siembras (Mapa del Legado)')
            ->setDefaultSort(['publicado' => 'ASC', 'fechaSiembra' => 'DESC', 'id' => 'DESC'])
            ->setPaginatorPageSize(15);
    }

    public function configureAssets(Assets $assets): Assets
    {
        return $assets
            ->addCssFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css')
            ->addJsFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js')
            ->addJsFile('/js/admin-mapa-picker.js');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('tipoPunto', 'Tipo de marcador')->setChoices(Siembra::TIPOS_PUNTO))
            ->add(TextFilter::new('municipio', 'Municipio'))
            ->add(TextFilter::new('especiePrincipal', 'Especie'))
            ->add(BooleanFilter::new('publicado', 'Publicado'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield FormField::addFieldset('Datos de la Jornada de Siembra');
        yield TextField::new('nombreLugar', $esListado ? 'Lugar' : 'Nombre del lugar / Finca / Sede')
            ->setMaxLength(32);
        yield ChoiceField::new('tipoPunto', $esListado ? 'Tipo' : 'Tipo de marcador en el mapa')
            ->setChoices($esListado ? [
                'Siembra' => Siembra::TIPO_SIEMBRA,
                'Sede Principal' => Siembra::TIPO_SEDE_PRINCIPAL,
                'Vivero / Sede' => Siembra::TIPO_VIVERO_SEDE,
            ] : Siembra::TIPOS_PUNTO)
            ->renderAsBadges([
                Siembra::TIPO_SEDE_PRINCIPAL => 'warning',
                Siembra::TIPO_VIVERO_SEDE => 'info',
                Siembra::TIPO_SIEMBRA => 'success',
            ])
            ->setHelp('Elige "Sede Principal" para mostrar un pin más grande y dorado siempre visible encima de los clusters.');
        yield TextField::new('municipio', 'Municipio / Zona')
            ->setRequired(false)
            ->setHelp('Ej. Tunja, Toca, Jenesano, Cómbita, Samacá.')
            ->hideOnIndex();
        yield DateField::new('fechaSiembra', $esListado ? 'Fecha' : 'Fecha de siembra')
            ->setFormat('yyyy-MM-dd');
        yield IntegerField::new('numeroPlantas', $esListado ? 'Plantas' : 'Plantas sembradas');
        yield TextField::new('especiePrincipal', 'Especie principal')
            ->hideOnIndex();
        yield BooleanField::new('publicado', $esListado ? 'Visible' : 'Visible en el mapa');

        yield FormField::addFieldset('Ubicación GPS (Mapa Interactivo)')
            ->setHelp('Pega cualquier enlace de Google Maps (incluso acortado maps.app.goo.gl) y pulsa "Resolver enlace", o haz clic directamente en el mapa interactivo para ubicar el pin.');
        yield TextField::new('urlGoogleMapsOriginal', 'Enlace de Google Maps')
            ->setRequired(false)
            ->setFormTypeOption('attr', ['data-mapa-url' => '1', 'placeholder' => 'https://maps.app.goo.gl/... o "5.5463, -73.1793"'])
            ->hideOnIndex();
        yield TextField::new('latitud', 'Latitud')
            ->setFormTypeOption('attr', ['data-mapa-lat' => '1'])
            ->hideOnIndex();
        yield TextField::new('longitud', 'Longitud')
            ->setFormTypeOption('attr', ['data-mapa-lng' => '1'])
            ->hideOnIndex();

        yield FormField::addFieldset('Fotografía, Historia y Videos (Ficha de Detalle)');
        yield ImageField::new('imagenPrincipal', 'Fotografía principal')
            ->setBasePath('uploads/siembras')
            ->setUploadDir('public/uploads/siembras')
            ->setUploadedFileNamePattern('siembra-[slug]-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Esta primera foto se verá en el popup del mapa y en la ficha detallada de la siembra.')
            ->hideOnIndex();
        yield TextareaField::new('descripcion', 'Descripción / Crónica de la jornada')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('videosYoutube', 'Videos de YouTube (uno por línea)')
            ->setRequired(false)
            ->setHelp('Los videos se mostrarán embebidos dentro de la ficha de detalle al hacer clic en la siembra.')
            ->hideOnIndex();

        yield FormField::addFieldset('Registro Comunitario y Cupón 10%')
            ->setHelp('Datos enviados cuando un miembro de la comunidad registra sus árboles desde el formulario público.');
        yield TextField::new('reportadoPorNombre', 'Sembrador / Guardián')
            ->setRequired(false)
            ->setHelp('Si se llena, aparece públicamente junto al árbol en el mapa.')
            ->hideOnIndex();
        yield TextField::new('reportadoPorEmail', 'Correo del participante (privado)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('codigoDescuentoEnviado', 'Código 10% asignado')
            ->setRequired(false)
            ->setHelp('Código único enviado al participante para validar su 10% de descuento en compras.')
            ->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararSiembra($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararSiembra($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function prepararSiembra(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof Siembra) {
            return;
        }

        $entityInstance->setActualizadoEn(new \DateTimeImmutable());

        $url = $entityInstance->getUrlGoogleMapsOriginal();
        $esDefault = $entityInstance->getLatitud() === '5.5352800' && $entityInstance->getLongitud() === '-73.3677800';

        if ($url !== null && $esDefault) {
            $res = $this->mapsResolver->resolve($url);
            if ($res !== null) {
                $entityInstance->setLatitud($res['lat']);
                $entityInstance->setLongitud($res['lng']);
            }
        }

        if ($entityInstance->getImagenPrincipal()) {
            $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'siembras';
            $optimized = $this->imageOptimizer->optimizeInPlace($dir, $entityInstance->getImagenPrincipal(), 1600);
            $entityInstance->setImagenPrincipal($optimized);
        }
    }
}
