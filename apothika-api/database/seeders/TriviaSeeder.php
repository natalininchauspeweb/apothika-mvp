<?php

namespace Database\Seeders;

use App\Models\Trivia;
use Illuminate\Database\Seeder;

class TriviaSeeder extends Seeder
{
    public function run(): void
    {
        $trivias = [
            // ========================
            // VERANO (Dic – Feb)
            // ========================
            [
                'category' => 'Dermocosmética',
                'season' => 'summer',
                'question' => '¿Cada cuántas horas conviene reaplicar el protector solar cuando estás al aire libre?',
                'options' => [
                    'Una sola vez a la mañana alcanza para todo el día',
                    'Cada 2 horas, o después de transpirar o meterte al agua',
                    'Solo cuando sentís calor o ardor en la piel',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Los filtros solares pierden eficacia con la radiación UV, el sudor y el roce. Reaplicar cada 2 horas mantiene la protección activa incluso en días nublados.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Hidratación',
                'season' => 'summer',
                'question' => '¿Cuándo es el momento ideal para hidratarse durante el día?',
                'options' => [
                    'Solo cuando sentís mucha sed',
                    'De forma distribuida a lo largo del día, incluso antes de tener sed',
                    'Únicamente durante las comidas principales',
                ],
                'correct_option_index' => 1,
                'explanation' => 'La sed es una señal tardía de deshidratación leve. Tomar agua de forma constante ayuda a la concentración, la piel y la función renal, especialmente en días calurosos.',
                'points_reward' => 25,
            ],
            [
                'category' => 'Fotoprotección',
                'season' => 'summer',
                'question' => 'En verano, ¿en qué franja horaria es más intensa la radiación UV y conviene evitar la exposición directa al sol?',
                'options' => [
                    'Entre las 8 y las 10 de la mañana',
                    'Entre las 10 y las 16 horas',
                    'Después de las 17 horas',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Entre las 10 y las 16 hs los rayos UVB alcanzan su pico máximo. Buscar sombra, usar sombrero, anteojos con filtro UV y protector FPS 30 o superior reduce el daño solar acumulado.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Cuidado en Verano',
                'season' => 'summer',
                'question' => 'Ante una ola de calor, ¿cuál es la medida preventiva más recomendable para adultos mayores y niños?',
                'options' => [
                    'Ofrecer agua fresca con frecuencia aunque no pidan, usar ropa liviana y permanecer en espacios ventilados',
                    'Esperar a que tengan sed y ofrecer bebidas muy azucaradas o con cafeína',
                    'Salir a caminar al mediodía para acostumbrar el cuerpo al calor',
                ],
                'correct_option_index' => 0,
                'explanation' => 'Los niños pequeños y los adultos mayores perciben menos la sed. Mantener ambientes frescos, ofrecer agua segura seguido y evitar el sol al mediodía previene el golpe de calor.',
                'points_reward' => 30,
            ],

            // ========================
            // OTOÑO (Mar – May)
            // ========================
            [
                'category' => 'Salud Capilar',
                'season' => 'autumn',
                'question' => 'Entre marzo y abril suele notarse mayor caída del cabello. ¿A qué se debe principalmente este fenómeno?',
                'options' => [
                    'Es siempre señal de una enfermedad grave e irreversible',
                    'A una renovación fisiológica estacional del ciclo capilar (efluvio estacional)',
                    'A lavarse el pelo con agua tibia más de una vez por semana',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Durante el otoño muchos folículos entran en fase de recambio tras el verano. Suele durar algunas semanas; si persiste más de 2 o 3 meses, conviene consultar en la farmacia o al dermatólogo.',
                'points_reward' => 35,
            ],
            [
                'category' => 'Salud Capilar',
                'season' => 'autumn',
                'question' => '¿Qué hábito diario ayuda a proteger la fibra capilar durante la época de caída estacional?',
                'options' => [
                    'Lavar con agua muy caliente y usar planchita todos los días sin protector térmico',
                    'Usar agua tibia, masajear suavemente el cuero cabelludo y mantener una alimentación variada',
                    'Dejar de cepillarse y evitar lavar el cabello por completo',
                ],
                'correct_option_index' => 1,
                'explanation' => 'El lavado suave con agua tibia mantiene sano el cuero cabelludo sin debilitar la fibra. Una dieta con proteínas, hierro y zinc acompaña el crecimiento del cabello nuevo.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Prevención Estacional',
                'season' => 'autumn',
                'question' => 'Con la llegada de las primeras mañanas frías en otoño, ¿qué hábito simple reduce los contagios en ambientes cerrados?',
                'options' => [
                    'Mantener todas las ventanas herméticamente cerradas todo el día',
                    'Ventilar los ambientes al menos unos minutos por día para renovar el aire',
                    'Tomar un antibiótico preventivo al primer estornudo',
                ],
                'correct_option_index' => 1,
                'explanation' => 'La ventilación cruzada reduce la concentración de virus respiratorios en interiores. Nunca se deben tomar antibióticos sin receta, ya que no actúan contra los virus.',
                'points_reward' => 30,
            ],

            // ========================
            // INVIERNO (Jun – Ago)
            // ========================
            [
                'category' => 'Dermocosmética',
                'season' => 'winter',
                'question' => 'En invierno el frío y la calefacción resecan la piel. ¿Cuál es el mejor momento para aplicar crema hidratante corporal?',
                'options' => [
                    'Dentro de los primeros minutos después de la ducha tibia, con la piel apenas húmeda',
                    'Solo una vez por semana antes de salir al frío',
                    'Inmediatamente después de una ducha muy caliente y prolongada',
                ],
                'correct_option_index' => 0,
                'explanation' => 'El agua muy caliente barre los lípidos protectores de la piel. Aplicar una emulsión hidratante tras una ducha tibia ayuda a sellar la humedad y reparar la barrera cutánea.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Higiene y Defensas',
                'season' => 'winter',
                'question' => '¿Cuánto tiempo mínimo debe durar el lavado de manos con agua y jabón para ser realmente efectivo contra virus invernales?',
                'options' => [
                    'Un enjuague rápido de 5 segundos alcanza',
                    'Al menos 20 segundos frotando palmas, dorsos, entre dedos y uñas',
                    'Solo hace falta lavarse si las manos se ven sucias',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Frotar con agua y jabón durante al menos 20 segundos desactiva la capa lipídica de la mayoría de los virus respiratorios y sigue siendo una de las barreras preventivas más eficaces.',
                'points_reward' => 25,
            ],
            [
                'category' => 'Cuidado Invernal',
                'season' => 'winter',
                'question' => 'En los meses de invierno con menos horas de sol, ¿qué conviene hacer si creés que te falta vitamina D?',
                'options' => [
                    'Empezar a tomar dosis altas por cuenta propia',
                    'Consultar con tu médico o farmacéutico antes de incorporar cualquier suplemento',
                    'Suspender por completo los alimentos lácteos y pescados',
                ],
                'correct_option_index' => 1,
                'explanation' => 'El nivel de vitamina D se evalúa con un análisis clínico y la dosis depende de cada persona. El asesoramiento profesional evita tanto el déficit como el exceso innecesario.',
                'points_reward' => 30,
            ],

            // ========================
            // PRIMAVERA (Sep – Nov)
            // ========================
            [
                'category' => 'Alergias Estacionales',
                'season' => 'spring',
                'question' => 'Durante la primavera, ¿qué medida práctica ayuda a reducir el contacto con el polen en casa?',
                'options' => [
                    'Dejar las ventanas abiertas de par en par en los días ventosos',
                    'Ventilar en horarios de menor polinización, lavar la cara al llegar y cambiar la ropa usada al aire libre',
                    'Colgar la ropa húmeda debajo de los árboles en flor',
                ],
                'correct_option_index' => 1,
                'explanation' => 'El polen se adhiere a la piel, el cabello y las prendas. Ducharse o lavarse el rostro al volver del exterior y usar anteojos de sol disminuye la irritación ocular y nasal.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Fotoprotección',
                'season' => 'spring',
                'question' => 'En un día templado y nublado de primavera, ¿hace falta usar protector solar?',
                'options' => [
                    'No, las nubes bloquean el 100% de la radiación ultravioleta',
                    'Sí, porque gran parte de la radiación UVA atraviesa las nubes y provoca fotoenvejecimiento',
                    'Solo si la temperatura supera los 30 grados',
                ],
                'correct_option_index' => 1,
                'explanation' => 'La radiación UV no depende de la sensación térmica. Incluso con cielo nublado llega a la piel, por eso el protector solar diario es el principal aliado preventivo desde la primavera.',
                'points_reward' => 30,
            ],

            // ========================
            // TODO EL AÑO (Permanente)
            // ========================
            [
                'category' => 'Uso Responsable',
                'season' => 'all_year',
                'question' => 'Si el médico te recetó un antibiótico por 7 días y al día 3 ya te sentís bien, ¿qué debés hacer?',
                'options' => [
                    'Suspenderlo para no sobrecargar el organismo',
                    'Tomar la mitad de la dosis hasta terminar la caja',
                    'Completar los 7 días indicados por el profesional',
                ],
                'correct_option_index' => 2,
                'explanation' => 'Interrumpir un antibiótico antes de tiempo permite que sobrevivan las bacterias más fuertes y genera resistencia antimicrobiana.',
                'points_reward' => 35,
            ],
            [
                'category' => 'Botiquín en Casa',
                'season' => 'all_year',
                'question' => '¿Cuál es el mejor lugar de la casa para guardar tus medicamentos de uso habitual?',
                'options' => [
                    'En el botiquín del baño para tenerlos a mano',
                    'En un lugar fresco, seco, protegido de la luz y fuera del alcance de niños',
                    'Sobre la mesada de la cocina cerca de la hornalla',
                ],
                'correct_option_index' => 1,
                'explanation' => 'El vapor de la ducha y el calor de la cocina degradan los principios activos. Un placard o cajón seco y ventilado conserva intacta su eficacia.',
                'points_reward' => 25,
            ],
            [
                'category' => 'Cuidado Cardiovascular',
                'season' => 'all_year',
                'question' => 'Antes de medirte la presión arterial en la farmacia o en casa, ¿qué hábito mejora la precisión?',
                'options' => [
                    'Tomar un café rápido para estar despierto',
                    'Reposar sentado 5 minutos con la espalda apoyada y sin cruzar las piernas',
                    'Medirla apenas terminás de caminar rápido',
                ],
                'correct_option_index' => 1,
                'explanation' => 'El reposo previo de 5 minutos, apoyar los pies en el piso sin cruzar las piernas y evitar cafeína 30 minutos antes evita lecturas falsamente elevadas.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Dermocosmética',
                'season' => 'all_year',
                'question' => '¿En qué orden conviene aplicar una rutina facial básica de mañana?',
                'options' => [
                    'Protector solar → Limpiador → Crema hidratante',
                    'Limpiador → Hidratante → Protector solar como último paso',
                    'Crema hidratante → Protector solar → Limpiador',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Primero se limpia la piel, luego se hidrata y por último se sella con protector solar para formar una barrera uniforme frente a los rayos UV.',
                'points_reward' => 30,
            ],
            [
                'category' => 'Descanso y Bienestar',
                'season' => 'all_year',
                'question' => '¿Qué hábito nocturno favorece una mejor calidad de sueño?',
                'options' => [
                    'Usar el celular con brillo alto hasta quedarse dormido',
                    'Mantener horarios regulares y reducir pantallas 45 minutos antes de acostarse',
                    'Cenar comidas muy pesadas justo antes de dormir',
                ],
                'correct_option_index' => 1,
                'explanation' => 'La luz azul de las pantallas inhibe la liberación natural de melatonina. Bajar estímulos antes de dormir facilita un descanso reparador.',
                'points_reward' => 25,
            ],
            [
                'category' => 'Prevención',
                'season' => 'all_year',
                'question' => '¿Qué significa la fecha de vencimiento impresa en un medicamento?',
                'options' => [
                    'Que sirve hasta 6 meses después si la caja está cerrada',
                    'El último mes hasta el cual el laboratorio garantiza su seguridad y eficacia',
                    'Solo aplica a jarabes y cremas, no a comprimidos',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Pasada esa fecha no debe consumirse ningún medicamento. Consultá siempre en tu farmacia cómo desechar de forma segura los envases vencidos.',
                'points_reward' => 35,
            ],
        ];

        foreach ($trivias as $trivia) {
            Trivia::updateOrCreate(
                ['question' => $trivia['question']],
                [
                    'category' => $trivia['category'],
                    'season' => $trivia['season'],
                    'options' => $trivia['options'],
                    'correct_option_index' => $trivia['correct_option_index'],
                    'explanation' => $trivia['explanation'],
                    'points_reward' => $trivia['points_reward'],
                    'is_active' => true,
                ]
            );
        }
    }
}