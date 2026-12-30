<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CanonicalTournamentTier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * An invented club for the app screens on nembadminton.dk: `PREVIEW_SEEDER=HomepageShowcaseSeeder bin/preview`.
 * Every name, refId and ranking point is made up here; nothing is read from the BC37 fixture or production.
 *
 * Round 7 has exactly one mistake: Niveau finds Villads Ketsby on Hold 2, because he has more than 50 points more than
 * Hold 1's 4. HS, Storm Netkær. Both play that one match only, so swapping the two makes every Check pass.
 * Round 8 has the corrected Lineup, with an afbud from Aksel Fjerholm, who is on Hold 1.
 * Round 9 has Hold 1 half filled, so the player list (which leaves out placed players) has players to choose from.
 */
class HomepageShowcaseSeeder extends Seeder
{
    use SeedsSquadCategories;

    public const CLUB_ID = 990001;

    public const ROUND_WITH_MISTAKE = 'showcaseround07xxxxxxxxx';

    public const ROUND_WITH_CANCELLATION = 'showcaseround08xxxxxxxxx';

    public const ROUND_IN_PROGRESS = 'showcaseround09xxxxxxxxx';

    private const VERSION = '2027-01-02';

    /** name => [single, double, mixed]. The last ones are on no Team. */
    private const MEN = [
        'Aksel Fjerholm' => [2451, 2388, 2204],
        'Bertram Slagby' => [2386, 2342, 2168],
        'Sylvester Nethøj' => [2317, 2265, 2090],
        'Villads Ketsby' => [2243, 2102, 1985],
        'Storm Netkær' => [2121, 2080, 1972],
        'Hjalmar Bagslund' => [2098, 2410, 2362],
        'Konrad Servholm' => [2054, 2336, 2291],
        'Otto Fjerskov' => [2032, 2248, 2075],
        'Valdemar Dropsø' => [2067, 2041, 1930],
        'Thorvald Smedsher' => [1996, 1987, 1902],
        'Eskild Banekær' => [1912, 1955, 1874],
        'Laurits Ketskov' => [1874, 2136, 2085],
        'Viggo Halbæk' => [1833, 2093, 2021],
        'Ejnar Linjeby' => [1806, 2012, 1866],
        'Rufus Clearby' => [1748, 1830, 1790],
        'Alfred Fjerbæk' => [1702, 1794, 1733],
        'Kasimir Nethus' => [1655, 1716, 1698],
        'Anton Fjerdal' => [1618, 1690, 1641],
        'Birk Smedslag' => [1584, 1655, 1602],
        'Carlo Netbjerg' => [1541, 1612, 1577],
        'Elias Ketsmark' => [1497, 1570, 1533],
        'Frode Banehøj' => [1452, 1523, 1480],
        'Gorm Dropslund' => [1406, 1481, 1437],
        'Holger Servbæk' => [1363, 1429, 1395],
        'Ivar Linjedal' => [1318, 1386, 1340],
    ];

    private const WOMEN = [
        'Asta Fjerlund' => [2306, 2215, 2051],
        'Selma Ketsholm' => [2214, 2178, 2010],
        'Dagmar Netsø' => [2020, 2290, 2243],
        'Ingrid Slagholt' => [1986, 2232, 2196],
        'Liva Servborg' => [1954, 1931, 1840],
        'Karla Banelund' => [1887, 1902, 1811],
        'Ellinor Dropsby' => [1760, 2044, 1998],
        'Tilde Halkær' => [1725, 1996, 1950],
        'Sigrid Linjeskov' => [1690, 1788, 1742],
        'Agnete Fjersted' => [1624, 1705, 1661],
    ];

    /** Hold 1 and Hold 2 as in round 7. */
    private const LINEUP = [
        [
            'MD' => [['Hjalmar Bagslund', 'Dagmar Netsø'], ['Konrad Servholm', 'Ingrid Slagholt']],
            'DS' => [['Asta Fjerlund'], ['Selma Ketsholm']],
            'HS' => [['Aksel Fjerholm'], ['Bertram Slagby'], ['Sylvester Nethøj'], ['Storm Netkær']],
            'DD' => [['Dagmar Netsø', 'Ingrid Slagholt'], ['Asta Fjerlund', 'Selma Ketsholm']],
            'HD' => [['Hjalmar Bagslund', 'Aksel Fjerholm'], ['Bertram Slagby', 'Konrad Servholm'], ['Sylvester Nethøj', 'Otto Fjerskov']],
        ],
        [
            'MD' => [['Laurits Ketskov', 'Ellinor Dropsby'], ['Viggo Halbæk', 'Tilde Halkær']],
            'DS' => [['Liva Servborg'], ['Karla Banelund']],
            'HS' => [['Villads Ketsby'], ['Valdemar Dropsø'], ['Thorvald Smedsher'], ['Eskild Banekær']],
            'DD' => [['Ellinor Dropsby', 'Tilde Halkær'], ['Liva Servborg', 'Karla Banelund']],
            'HD' => [['Laurits Ketskov', 'Viggo Halbæk'], ['Valdemar Dropsø', 'Ejnar Linjeby'], ['Thorvald Smedsher', 'Eskild Banekær']],
        ],
    ];

    public function run(): void
    {
        $this->call(OAuthClientSeeder::class);
        $this->call(RolesAndPermissionsSeeder::class);
        $this->seedClubhouse();
        $this->call(ModelHasRoleSeeder::class);
        $this->call(TournamentTierSeeder::class);
        DB::table('seasons')->insert(['id' => 2026, 'season_name' => '2026/2027']);

        $players = [...$this->seedMembers('M', self::MEN), ...$this->seedMembers('K', self::WOMEN)];
        $teams = [
            $this->seedTeam('Fjerby 1', CanonicalTournamentTier::DIVISION_3),
            $this->seedTeam('Fjerby 2', CanonicalTournamentTier::DANMARKSSERIEN),
        ];

        $corrected = self::LINEUP;
        $corrected[0]['HS'][3] = ['Villads Ketsby'];
        $corrected[1]['HS'][0] = ['Storm Netkær'];

        $this->seedRound(self::ROUND_WITH_MISTAKE, 7, '2027-01-16', $teams, self::LINEUP, $players);
        $this->seedRound(self::ROUND_WITH_CANCELLATION, 8, '2027-01-30', $teams, $corrected, $players);
        $inProgress = $corrected[0];
        $inProgress['HS'] = [['Aksel Fjerholm'], ['Bertram Slagby'], [], []];
        $inProgress['HD'] = [['Hjalmar Bagslund', 'Aksel Fjerholm'], [], []];
        $this->seedRound(self::ROUND_IN_PROGRESS, 9, '2027-02-13', $teams, [$inProgress], $players);
        $this->seedCancellation($players['Aksel Fjerholm']['refId'], '2027-01-30');
    }

    private function seedClubhouse(): void
    {
        DB::table('clubs')->insert(['id' => self::CLUB_ID, 'name1' => 'Fjerby Badminton', 'initialized' => 1, 'badmintonPlayerId' => self::CLUB_ID]);
        DB::table('clubhouses')->insert(['id' => 1, 'name' => 'Fjerby Badminton', 'email' => 'testing@gmail.com', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('clubhouse_club')->insert(['club_id' => self::CLUB_ID, 'clubhouse_id' => 1]);
        $user = User::factory()->state(['email' => 'testing@gmail.com', 'name' => 'Holdleder'])->createOne();
        $user->clubhouse()->associate(1)->save();
        DB::table('clubhouse_user')->insert(['clubhouse_id' => 1, 'user_id' => $user->id]);
    }

    /**
     * @param  array<string, array{int, int, int}>  $points
     * @return array<string, array<string, mixed>> Players by name, as SeedsSquadCategories reads them
     */
    private function seedMembers(string $gender, array $points): array
    {
        $players = [];
        foreach (array_keys($points) as $index => $name) {
            // Reads as a date of birth in the 1990s; the ending keeps men and women apart.
            $refId = sprintf('%02d%02d%02d-%d', 90 + $index % 10, 1 + $index % 12, 1 + $index, $gender === 'M' ? 98 : 99);
            $id = DB::table('members')->insertGetId([
                'name' => $name, 'refId' => $refId, 'gender' => $gender, 'playable' => true, 'inactive' => false,
            ]);
            DB::table('club_member')->insert(['club_id' => self::CLUB_ID, 'member_id' => $id]);

            foreach (array_combine(SeasonLineupGenerator::RANKING_CATEGORIES[$gender], $points[$name]) as $category => $value) {
                DB::table('points')->insert([
                    'member_id' => $id, 'points' => $value, 'category' => $category,
                    'version' => self::VERSION, 'vintage' => 'SEN', 'position' => null,
                ]);
            }
            $players[$name] = [
                'name' => $name, 'refId' => $refId, 'gender' => $gender,
                'versions' => [self::VERSION => ['rows' => DB::table('points')->where('member_id', $id)->get()->all()]],
            ];
        }

        return $players;
    }

    private function seedTeam(string $name, CanonicalTournamentTier $tier): int
    {
        return DB::table('teams')->insertGetId([
            'name' => $name, 'clubhouse_id' => 1, 'season_id' => 2026,
            'tier_id' => DB::table('tournament_tiers')->where('tier_name', $tier->value)->sole()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * @param  list<int>  $teams
     * @param  list<array<string, list<list<string>>>>  $lineup
     * @param  array<string, array<string, mixed>>  $players
     */
    private function seedRound(string $id, int $round, string $date, array $teams, array $lineup, array $players): void
    {
        DB::table('team_rounds')->insert([
            'id' => $id, 'name' => 'Runde '.$round, 'user_id' => 1, 'clubhouse_id' => 1, 'season_id' => 2026,
            'round' => $round, 'game_date' => $date, 'version' => self::VERSION,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($lineup as $index => $categories) {
            $squadId = DB::table('squads')->insertGetId([
                'playerLimit' => 10, 'team_round_id' => $id, 'team_id' => $teams[$index], 'order' => $index + 1,
                'name' => 'Fjerby '.($index + 1),
                'playing_datetime' => $date.($index === 0 ? ' 13:00:00' : ' 10:00:00'), 'playing_place' => 'Fjerbyhallen',
                'version' => self::VERSION, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($categories as $category => $matches) {
                foreach ($matches as $match => $names) {
                    $this->seedCategory($squadId, null, [
                        'category' => $category, 'name' => ($match + 1).'. '.$category,
                        'players' => array_map(fn (string $name) => $players[$name], $names),
                    ], self::VERSION);
                }
            }
        }
    }

    private function seedCancellation(string $refId, string $date): void
    {
        $collector = DB::table('cancellation_collectors')->insertGetId([
            'user_id' => 1, 'clubhouse_id' => 1, 'email' => 'testing@gmail.com',
            'sharing_id' => 'showcaseafbudxxxxxxxxxxx', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cancellation_collector_clubs')->insert(['cancellation_collector_id' => $collector, 'club_id' => self::CLUB_ID]);
        $cancellation = DB::table('cancellations')->insertGetId([
            'refId' => $refId, 'cancellation_collector_id' => $collector, 'message' => 'Jeg er desværre væk den weekend.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cancellation_dates')->insert(['cancellation_id' => $cancellation, 'date' => $date]);
    }
}
