<?php

namespace Database\Factories;

use App\Entities\Entity;
use App\Entities\EntityTranslation;
use App\EntitiesLookup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Entities\EntitiesLookup>
 */
class EntitiesLookupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {


        if (env("APP_ENV") != "production" ) {
            EntitiesLookup::truncate();
            $codes = $this->getMixCodes();
            $names_ar = $this->getMixName('ar');
            $names_en = $this->getMixName('en');
            return [
                'ENT_ID' => $this->faker->word,
                'ENT_CD' => $this->faker->randomElement($codes),
                'ENT_NAME_AR' => $this->faker->randomElement($names_ar),
                'ENT_NAME_EN' => $this->faker->randomElement($names_en),
                'ENT_DESC_AR' => NULL,
                'ENT_DESC_EN' => NULL,
                'PARENT_ENT_ID' => NULL,
                'ENT_TYPE_ID' => 1,
                'CREATED_ON' => '2019-02-06',
                'UPDATED_ON' => '2023-05-26',
                'DELETED_FLG' => 0, //$this->faker->randomElement([0,1]),
                'LOGO' => NULL,
                'MEDIUM_LOGO' => NULL,
                'SMALL_LOGO' => NULL,
            ];
        }

        // return [];
    }

    public  function getMixCodes()
    {
        $fakeArray = array_map(fn() => $this->faker->word, range(1, 50));
        $codes =  Entity::pluck('code')->toArray();
        return  \array_merge($codes, $fakeArray);
    }
    public  function getMixName($lang='ar')
    {
        $fakeArray = array_map(fn() => $this->faker->word, range(1, 50));
        $names =  EntityTranslation::where('locale',$lang)->pluck('name')->toArray();
        return  \array_merge($names, $fakeArray);

        // return  \array_merge($codes, $fakeArray);
    }
}
