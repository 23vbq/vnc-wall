<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Pagination;

use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

final class PaginationTemplateTest extends KernelTestCase
{
    public function testRendersRangeAndLinksOnMiddlePage(): void
    {
        $page = new WindowPage(array_fill(0, 10, 'item'), 95, Window::fromPageNumberAndSize(5, 10));

        $pagination = $this->render($page);

        self::assertSame('Showing 41 - 50 of 95', $pagination->filter('div > span')->text());
        self::assertSame('5', $pagination->filter('nav [aria-current="page"]')->text());
        self::assertSame('/?page=4', $pagination->filter('a[rel="prev"]')->attr('href'));
        self::assertSame('/?page=6', $pagination->filter('a[rel="next"]')->attr('href'));
        self::assertSame('/?page=10', $pagination->filter('a[aria-label="Page 10"]')->attr('href'));
    }

    public function testKeepsOtherQueryParametersInLinks(): void
    {
        $page = new WindowPage(array_fill(0, 10, 'item'), 20, Window::fromPageNumberAndSize(1, 10));

        $pagination = $this->render($page, ['search' => 'jan', 'page' => '1']);

        self::assertSame('/?search=jan&page=2', $pagination->filter('a[rel="next"]')->attr('href'));
    }

    public function testHasNoPreviousLinkOnFirstPage(): void
    {
        $page = new WindowPage(array_fill(0, 10, 'item'), 20, Window::fromPageNumberAndSize(1, 10));

        $pagination = $this->render($page);

        self::assertCount(0, $pagination->filter('a[rel="prev"]'));
        self::assertCount(1, $pagination->filter('a[rel="next"]'));
    }

    public function testHasNoNextLinkOnLastPage(): void
    {
        $page = new WindowPage(array_fill(0, 5, 'item'), 15, Window::fromPageNumberAndSize(2, 10));

        $pagination = $this->render($page);

        self::assertSame('Showing 11 - 15 of 15', $pagination->filter('div > span')->text());
        self::assertCount(1, $pagination->filter('a[rel="prev"]'));
        self::assertCount(0, $pagination->filter('a[rel="next"]'));
    }

    public function testHidesNavigationWhenEverythingFitsOnOnePage(): void
    {
        $page = new WindowPage(['item'], 1, Window::fromPageNumberAndSize(1, 10));

        $pagination = $this->render($page);

        self::assertSame('Showing 1 - 1 of 1', $pagination->filter('div > span')->text());
        self::assertCount(0, $pagination->filter('nav'));
    }

    public function testInformsAboutNoResults(): void
    {
        $page = new WindowPage([], 0, Window::fromPageNumberAndSize(1, 10));

        $pagination = $this->render($page);

        self::assertSame('No results', $pagination->filter('div > span')->text());
        self::assertCount(0, $pagination->filter('nav'));
    }

    /**
     * @param WindowPage<string>    $page
     * @param array<string, string> $query
     */
    private function render(WindowPage $page, array $query = []): Crawler
    {
        $request = new Request($query, attributes: ['_route' => 'app_dashboard', '_route_params' => []]);
        self::getContainer()->get(RequestStack::class)->push($request);

        return new Crawler(self::getContainer()->get(Environment::class)->render('_pagination.html.twig', ['page' => $page]));
    }
}
