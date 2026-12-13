<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Rubros del directorio. El "icon" es el nombre del ícono Lucide que se muestra en los filtros.
     */
    public function run(): void
    {
        $categories = [
            ['id' => 'comidas_rapidas', 'label' => 'Comidas Rápidas', 'icon' => 'utensils'],
            ['id' => 'comidas_tipicas', 'label' => 'Comidas Típicas & Quesillos', 'icon' => 'utensils'],
            ['id' => 'tecnologia', 'label' => 'Tecnología y Telefonía', 'icon' => 'zap'],
            ['id' => 'belleza', 'label' => 'Belleza, Barbería & Spa', 'icon' => 'coffee'],
            ['id' => 'hoteles', 'label' => 'Hoteles & Hospedaje', 'icon' => 'hotel'],
            ['id' => 'supermercados', 'label' => 'Supermercados & Víveres', 'icon' => 'store'],
            ['id' => 'ferreteria', 'label' => 'Ferretería & Construcción', 'icon' => 'hard-hat'],
            ['id' => 'veterinaria', 'label' => 'Veterinaria & Mascotas', 'icon' => 'sparkles'],
            ['id' => 'panaderias', 'label' => 'Panaderías & Pastelería', 'icon' => 'coffee'],
            ['id' => 'transporte', 'label' => 'Transporte Público', 'icon' => 'truck'],
            ['id' => 'droguerias', 'label' => 'Droguerías', 'icon' => 'pill'],
            ['id' => 'domicilios', 'label' => 'Mensajería & Domicilios', 'icon' => 'bike'],
            ['id' => 'acarreos', 'label' => 'Acarreos y Mudanzas', 'icon' => 'package'],
            ['id' => 'electricistas', 'label' => 'Electricistas', 'icon' => 'zap'],
            ['id' => 'maestros', 'label' => 'Maestros de Obra', 'icon' => 'hard-hat'],
        ];

        // Rubros que aparecen en la guía turística
        $tourism = ['comidas_tipicas', 'hoteles'];

        foreach ($categories as $position => $category) {
            Category::updateOrCreate(['id' => $category['id']], $category + [
                'position' => $position + 1,
                'is_tourism' => in_array($category['id'], $tourism, true),
            ]);
        }
    }
}
