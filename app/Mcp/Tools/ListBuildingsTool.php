<?php

namespace App\Mcp\Tools;

use App\Clients\StagHttpClient;
use App\Exceptions\StagException;
use App\Mcp\Concerns\ReportsDataFreshness;
use App\Mcp\Enums\City;
use App\Mcp\Enums\Location;
use App\Models\User;
use App\Services\Stag\ReferenceData;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-buildings The list is cached; if using_outdated_data is true, STAG could not be reached for a fresh copy, but buildings rarely change.')]
#[Title('List buildings The list is cached; if using_outdated_data is true, STAG could not be reached for a fresh copy, but buildings rarely change.')]
#[Description('University buildings (budovy): abbreviation, campus, street address, coordinates and a directions link. Call it to turn a building code such as "UC" into an address, or to see what is on a campus. Every filter is optional, and city defaults to the user\'s saved city; unfiltered there are 80+ buildings, so narrow by city, campus or address where you can. The list is cached; if using_outdated_data is true, STAG could not be reached for a fresh copy, but buildings rarely change.')]
#[IsReadOnly]
class ListBuildingsTool extends Tool
{
    use ReportsDataFreshness;

    // Docs: https://stag-ws.zcu.cz/ws/web?pp_locale=en&selectedTyp=REST&pp_reqType=render&pp_page=serviceList&addr=%2Fservices%2Frest2%2Fmistnost

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        /*
         * schema() is invoked as a plain closure (see JsonSchemaTypeFactory::object()),
         * not through the container, so it cannot take a #[CurrentUser] parameter like
         * handle() does. The default guard is the one the MCP route's auth middleware
         * matched (Sanctum or Passport), which is also what #[CurrentUser] resolves.
         */
        $city = auth()->user()?->preferences?->city;

        $cityDescription = 'Filter by city. Known values: '.implode(', ', City::values())
            .'. Any other city is matched as given, in case STAG adds one.';

        if ($city !== null) {
            $cityDescription .= " Defaults to '{$city}' from user preference.";
        }

        return [
            'city' => $schema->string()->description($cityDescription),
            'campus' => $schema->string()
                ->description('Filter by campus or part of town. Accepts a name ('.implode(', ', Location::labels()).') or its raw STAG code ('.implode(', ', Location::values()).'). Names match without regard to case or accents.'),
            'address' => $schema->string()
                ->description('Case-insensitive substring match against the street, house number, and city.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            ...$this->freshnessOutputSchema($schema),
            'total' => $schema->integer()
                ->description('How many buildings were returned.'),
            'buildings' => $schema->array()
                ->description('Buildings matching the filters.')
                ->items($schema->object([
                    // todo: would be cool to have a "learning" mechanism, essentially adding something like
                    //       `mcp_name`, note the mcp_ prefix, which would be learned as the app is being used
                    //       and it could provide better data as time goes on. probably needs a separate tool tho.
                    //       purely an idea for now.
                    'code' => $schema->string()->description('Building abbreviation, e.g. "UL".'),
                    'campus' => $schema->string()->description('Campus name, or the raw STAG campus code when it is not a known one.'),
                    'map_url' => $schema->anyOf([$schema->string()])->description('Directions link, or null.')->nullable(),
                    'address' => $schema->object([
                        'city' => $schema->anyOf([$schema->string()])->description('City, or null.')->nullable(),
                        'street' => $schema->anyOf([$schema->string()])->description('Street name, or null.')->nullable(),
                        'house_number' => $schema->anyOf([$schema->string()])->description('Street/house number, or null.')->nullable(),
                    ]),
                    'coordinates' => $schema->object([
                        'latitude' => $schema->anyOf([$schema->number()])->description('Building latitude, or null.')->nullable(),
                        'longitude' => $schema->anyOf([$schema->number()])->description('Building longitude, or null.')->nullable(),
                    ]),
                ])),
        ];
    }

    /**
     * Handle the tool request.
     */
    public function handle(Request $request, #[CurrentUser] ?User $user = null): ResponseFactory|Response
    {
        if ($user === null) {
            return Response::error('No authenticated user. The MCP client must send a bearer token.');
        }

        $filters = $request->validate([
            'city' => ['string', 'nullable'],
            'campus' => ['string', 'nullable'],
            'address' => ['string', 'nullable'],
        ], [
            'city' => 'city must be a city name as text, e.g. "'.City::values()[0].'".',
            'campus' => 'campus must be a campus name or STAG campus code as text, e.g. "'.Location::labels()[0].'".',
            'address' => 'address must be text to look for in the street, house number or city.',
        ]);

        // An agent has no reason to know the user's city unless told, so an
        // explicit filter always wins; only fall back to the saved preference
        // when the caller left 'city' out entirely.
        if (! isset($filters['city']) && $user->preferences?->city !== null) {
            $filters['city'] = $user->preferences->city;
        }

        try {
            $budovy = (new ReferenceData(new StagHttpClient($user)))->buildings();
        } catch (StagException $e) {
            return Response::error($e->getMessage());
        }

        $items = array_values(array_filter(
            $budovy->data,
            fn (array $row) => $this->matchesFilters($row, $filters),
        ));

        return Response::structured([
            ...$this->freshness($budovy),
            'total' => count($items),
            'buildings' => array_map($this->toBuilding(...), $items),
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{city?: string, campus?: string, address?: string}  $filters
     */
    private function matchesFilters(array $row, array $filters): bool
    {
        if (isset($filters['city']) && ! $this->matchesCity($row['obec'] ?? null, $filters['city'])) {
            return false;
        }

        if (isset($filters['campus']) && ! $this->matchesCampus($row['lokalita'] ?? null, $filters['campus'])) {
            return false;
        }

        if (isset($filters['address']) && ! $this->matchesAddress($row, $filters['address'])) {
            return false;
        }

        return true;
    }

    private function matchesCity(?string $obec, string $filter): bool
    {
        return $obec !== null && mb_strtolower($obec) === mb_strtolower(trim($filter));
    }

    /**
     * Accepts either a raw STAG code or a Campus label, so once label() stops
     * being a passthrough (see the fix-me on Campus), old and new-style calls
     * both keep working.
     */
    private function matchesCampus(?string $lokalita, string $filter): bool
    {
        if ($lokalita === null) {
            return false;
        }

        $filter = trim($filter);
        $resolved = Location::tryFrom(strtoupper($filter)) ?? Location::fromLabel($filter);

        return $resolved !== null
            ? $lokalita === $resolved->value
            : strcasecmp($lokalita, $filter) === 0;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function matchesAddress(array $row, string $needle): bool
    {
        $haystack = implode(' ', array_filter([
            $row['ulice'] ?? null,
            $row['cisloUlice'] ?? null,
            $row['obec'] ?? null,
        ]));

        return str_contains(mb_strtolower($haystack), mb_strtolower(trim($needle)));
    }

    /**
     * STAG mixes X/Y axes across its two coordinate pairs: gpsBudovaX/Y is
     * longitude/latitude, but gpsAdresniMistoX/Y is the reverse and redundant with it.
     * Only gpsBudova* is surfaced here, mapped explicitly rather than by position.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function toBuilding(array $row): array
    {
        return [
            'code' => $row['zkrBudovy'],
            'campus' => Location::tryFrom($row['lokalita'])?->label() ?? $row['lokalita'],
            'map_url' => $row['url'] ?? null,
            'address' => [
                'city' => $row['obec'] ?? null,
                'street' => $row['ulice'] ?? null,
                'house_number' => $row['cisloUlice'] ?? null,
            ],
            'coordinates' => [
                'latitude' => $row['gpsBudovaY'] ?? null,
                'longitude' => $row['gpsBudovaX'] ?? null,
            ],
        ];
    }
}
