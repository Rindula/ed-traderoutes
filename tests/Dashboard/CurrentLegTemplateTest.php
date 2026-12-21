<?php

declare(strict_types=1);

namespace App\Tests\Dashboard;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class CurrentLegTemplateTest extends TestCase
{
    public function testUnboundLegShowsEveryOfferAndExpectedLegProfit(): void
    {
        $html = $this->render($this->route($this->leg()));

        self::assertStringContainsString('Sol → Achenar', $html);
        self::assertStringContainsString('Buy at Galileo; sell at Dawes Hub.', $html);
        self::assertStringContainsString('8 t Gold:', $html);
        self::assertStringContainsString('2 t Silver:', $html);
        self::assertStringContainsString('buy at 1.200 Cr/t;', $html);
        self::assertStringContainsString('sell at 2.000 Cr/t', $html);
        self::assertStringContainsString('Expected leg profit: 7.000 Cr', $html);
    }

    public function testBoundLegShowsSaleWithoutTellingCommanderToBuyAgain(): void
    {
        $html = $this->render($this->route($this->leg(), bound: true));

        self::assertStringContainsString('Cargo committed. Sell at Dawes Hub.', $html);
        self::assertStringContainsString('sell at 2.000 Cr/t', $html);
        self::assertStringNotContainsString('buy at', strtolower($html));
    }

    public function testLegacyLegWithoutOffersStillShowsCargo(): void
    {
        $leg = $this->leg();
        unset($leg['offers'], $leg['profitCredits']);

        $html = $this->render($this->route($leg));

        self::assertStringContainsString('8 t Gold', $html);
        self::assertStringNotContainsString('Expected leg profit', $html);
    }

    public function testCompletedRouteDiffersFromNoRoute(): void
    {
        $completed = $this->render($this->route(null, completed: true));

        self::assertStringContainsString('Route completed', $completed);
        self::assertStringNotContainsString('No active route', $completed);
        self::assertStringContainsString('No active route', $this->render(null));
    }

    private function render(?array $route): string
    {
        $twig = new Environment(
            new FilesystemLoader(dirname(__DIR__, 2).'/templates'),
            ['strict_variables' => true],
        );

        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/'.$route));

        return $twig->render('components/Dashboard.html.twig', [
            'attributes' => '',
            'this' => ['dashboard' => [
                'activeRoute' => $route,
                'plugin' => ['status' => 'active', 'mode' => 'active', 'heartbeatFresh' => true],
                'cargo' => ['usedCapacity' => 0, 'capacity' => 32, 'uncertain' => false],
                'metrics' => ['creditsPerHour' => 9000, 'profitCredits' => 8000, 'jumps' => 2, 'tradeStops' => 1],
                'alternatives' => [],
                'routeCalculatedAt' => null,
            ]],
        ]);
    }

    private function route(?array $leg, bool $bound = false, bool $completed = false): array
    {
        return ['currentLeg' => $leg, 'bound' => $bound, 'completed' => $completed, 'nextStops' => []];
    }

    private function leg(): array
    {
        return [
            'sourceSystem' => 'Sol',
            'destinationSystem' => 'Achenar',
            'sourceStation' => 'Galileo',
            'destinationStation' => 'Dawes Hub',
            'commodity' => 'Gold',
            'quantity' => 8,
            'offers' => [
                ['commodity' => 'Gold', 'quantity' => 8, 'buyPrice' => 1200, 'sellPrice' => 2000],
                ['commodity' => 'Silver', 'quantity' => 2, 'buyPrice' => 800, 'sellPrice' => 1100],
            ],
            'profitCredits' => 7000,
        ];
    }
}
