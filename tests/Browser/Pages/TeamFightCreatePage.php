<?php

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Assert;

class TeamFightCreatePage extends Page
{
    private int $clubhouseId;

    public function __construct(int $clubhouseId)
    {
        $this->clubhouseId = $clubhouseId;
    }

    public function url(): string
    {
        return '/app/c-'.$this->clubhouseId.'/team-fight/create';
    }

    public function assert(Browser $browser): void
    {
        $browser->waitFor('@page');
    }

    /** @return array<string, string> */
    public function elements(): array
    {
        return [
            '@page' => "[dusk='team-fight-create-page']",
            '@name-input' => "[dusk='team-fight-name-input']",
            '@round-input' => "[dusk='team-fight-round-input']",
            '@date-picker' => "[dusk='team-fight-date-picker']",
            '@season-select' => "[dusk='team-fight-season-select-wrapper']",
            '@ranking-select' => "[dusk='team-fight-ranking-select']",
            '@ranking-field' => "[dusk='team-fight-ranking-field']",
            '@date-field' => "[dusk='team-fight-date-field']",
            '@date-guide' => "[dusk='team-round-date-guide']",
            '@submit-button' => "[dusk='team-fight-submit-button']",
        ];
    }

    public function assertCreationBlocked(Browser $browser): void
    {
        $browser->assertPathIs($this->url())->assertPresent('@page');
    }

    public function assertInvalidRound(Browser $browser): void
    {
        Assert::assertFalse($browser->script("return document.querySelector(\"[dusk='team-fight-round-input']\").checkValidity();")[0]);
    }

    /** A required select showing its placeholder is invalid, so the browser blocks the submit. */
    public function assertInvalidSeason(Browser $browser): void
    {
        $browser->waitUsing(5, 100, fn () => $browser->script("return document.querySelector(\"[dusk='team-fight-season-select-wrapper'] select\").checkValidity();")[0] === false);
    }

    public function assertInvalidRanking(Browser $browser): void
    {
        $browser->waitUsing(5, 100, fn () => $browser->script("return document.querySelector(\"[dusk='team-fight-ranking-select']\").checkValidity();")[0] === false);
    }

    public function clearSeason(Browser $browser): void
    {
        $browser->waitUsing(5, 100, fn () => (bool) $browser->script("return document.querySelector(\"[dusk='team-fight-season-select-wrapper'] select\").value;")[0]);
        $browser->script(<<<'JS'
            const select = document.querySelector("[dusk='team-fight-season-select-wrapper'] select");
            select.value = '';
            select.dispatchEvent(new Event('change', {bubbles: true}));
        JS);
    }

    public function clearRanking(Browser $browser): void
    {
        $browser->script(<<<'JS'
            const select = document.querySelector("[dusk='team-fight-ranking-select']");
            select.value = '';
            select.dispatchEvent(new Event('change', {bubbles: true}));
        JS);
    }

    /**
     * Set the round number on the b-numberinput.
     *
     * The dusk attribute on <b-numberinput> is forwarded directly to the
     * inner <input>, so @round-input resolves to the input itself. We set
     * the value via JS to ensure both the input and change events fire,
     * which Buefy listens on to update its v-model.
     */
    public function setRound(Browser $browser, int $round): void
    {
        $browser->script("
            var input = document.querySelector(\"[dusk='team-fight-round-input']\");
            input.value = '{$round}';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        ");
    }

    /**
     * Navigate the Buefy datepicker to a specific month/year and click a day.
     *
     * Buefy datepicker month/year selects don't respond to Dusk's native
     * select() — we must set the value via JS and dispatch input/change events.
     * Months are 0-indexed (0 = January, 6 = July, 11 = December).
     *
     * @param  int  $month  1-indexed month (1 = January, 7 = July, 12 = December)
     * @param  int  $year  Full year (e.g. 2025)
     * @param  int  $day  Day of the month (1-31)
     */
    public function selectDate(Browser $browser, int $month, int $year, int $day): void
    {
        $jsMonth = $month - 1; // Buefy months are 0-indexed

        $browser->click('@date-picker')
            ->waitFor('.datepicker .dropdown-content');

        // Set month
        $browser->script("
            var monthSel = document.querySelector('.datepicker .datepicker-header .select select');
            monthSel.value = '{$jsMonth}';
            monthSel.dispatchEvent(new Event('input'));
            monthSel.dispatchEvent(new Event('change'));
        ");

        // Set year (second <select> in the datepicker header)
        $browser->script("
            var yearSel = document.querySelectorAll('.datepicker .datepicker-header .select select')[1];
            yearSel.value = '{$year}';
            yearSel.dispatchEvent(new Event('input'));
            yearSel.dispatchEvent(new Event('change'));
        ");
        $browser->pause(300);

        // Click the day cell, skipping "is-nearby" cells (days from adjacent months)
        $browser->script("
            var cells = document.querySelectorAll('.datepicker .datepicker-body a.datepicker-cell');
            for (var i = 0; i < cells.length; i++) {
                if (cells[i].textContent.trim() === '{$day}' && !cells[i].classList.contains('is-nearby')) {
                    cells[i].click();
                    break;
                }
            }
        ");
        $browser->pause(300);
    }

    /**
     * Select a ranking version by matching its visible option text.
     *
     * Buefy's b-select wraps the native <select> — Dusk's select() sometimes
     * fails because the dusk attribute lands on a wrapper div. This method
     * finds the <option> whose text contains the given string and selects it
     * via JS with proper event dispatching.
     *
     * @param  string  $text  Partial text to match in option labels (e.g. "Juli 2025")
     */
    public function selectRankingByText(Browser $browser, string $text): void
    {
        $escapedText = addslashes($text);
        $textJson = json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $browser->waitFor('@ranking-select')
            ->waitUsing(10, 100, fn () => (bool) $browser->script("return Array.from(document.querySelector(\"[dusk='team-fight-ranking-select']\").options).some(option => option.text.includes({$textJson}));")[0])
            ->script("
                var sel = document.querySelector(\"[dusk='team-fight-ranking-select']\");
                var options = sel.options;
                for (var i = 0; i < options.length; i++) {
                    if (options[i].text.indexOf('{$escapedText}') !== -1) {
                        sel.selectedIndex = i;
                        sel.dispatchEvent(new Event('input'));
                        sel.dispatchEvent(new Event('change'));
                        break;
                    }
                }
            ");
    }

    /**
     * Fill in and submit the create team fight form.
     */
    public function createTeamFight(Browser $browser, string $name, int $day, string $rankingVersion): void
    {
        $browser->waitUntilEnabled('@name-input')
            ->type('@name-input', $name);

        $this->selectDay($browser, $day);

        $browser->select('@ranking-select', $rankingVersion)
            ->click('@submit-button');
    }

    /**
     * Select a season by its id (the year the season starts, e.g. 2025).
     *
     * The form auto-selects a season based on the chosen game date, so this
     * is only needed to override that default.
     */
    public function selectSeason(Browser $browser, int $seasonId): void
    {
        $browser->waitFor('@season-select')
            ->waitUsing(10, 100, fn () => (bool) $browser->script("return Array.from(document.querySelector(\"[dusk='team-fight-season-select-wrapper'] select\").options).some(option => option.value === '{$seasonId}');")[0])
            ->script("
                var sel = document.querySelector(\"[dusk='team-fight-season-select-wrapper'] select\");
                sel.value = '{$seasonId}';
                sel.dispatchEvent(new Event('input', { bubbles: true }));
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            ");
    }

    /**
     * Select a day from the open datepicker by day number (1-31).
     */
    public function selectDay(Browser $browser, int $day): void
    {
        $browser->click('@date-picker')
            ->waitFor('.datepicker .dropdown-content')
            ->script("document.querySelectorAll('.datepicker .datepicker-body a.datepicker-cell.is-selectable')[".($day - 1).'].click()');
    }
}
