<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\KnowledgeRepository;
use App\Service\Translator;
use DateTimeImmutable;

final class KnowledgeController extends AppController
{
    public function __construct(
        private readonly KnowledgeRepository $knowledge,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function index(): void
    {
        $categories = $this->knowledge->categories($this->translator->locale());
        $category = $this->queryString('category');
        if (!in_array($category, array_column($categories, 'slug'), true)) {
            $category = '';
        }

        $search = mb_substr($this->queryString('q'), 0, 200, 'UTF-8');
        $articles = array_map(
            fn (array $article): array => [
                ...$article,
                'dateLabel' => $this->translator->formatDate(
                    new DateTimeImmutable($article['publishedAt']),
                ),
            ],
            $this->knowledge->publishedArticles(
                $search,
                $category,
                $this->translator->locale(),
            ),
        );
        $authorState = $this->isAuthenticated()
            ? $this->knowledge->authorApplicationState(
                $this->getAuthenticatedUserId(),
            )
            : null;

        $this->render('knowledge', [
            'pageTitle' => $this->translate('knowledge.page_title'),
            'activePage' => 'community',
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'articles' => $articles,
            'authorState' => $authorState,
            'isAuthenticated' => $this->isAuthenticated(),
        ]);
    }

    public function show(int $id): void
    {
        $article = $this->knowledge->findPublishedArticle(
            $id,
            $this->translator->locale(),
        );

        if ($article === null) {
            $this->notFound();

            return;
        }

        $article['dateLabel'] = $this->translator->formatDate(
            new DateTimeImmutable((string) $article['publishedAt']),
        );

        $this->render('knowledge-article', [
            'pageTitle' => $article['title'],
            'activePage' => 'community',
            'article' => $article,
        ]);
    }

    public function authorRequest(): void
    {
        $this->requireAuthentication();
        $this->renderAuthorRequest();
    }

    public function submitAuthorRequest(): void
    {
        $this->requireAuthentication();

        if (!$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'community');
        }

        $submitted = $this->knowledge->submitAuthorRequest(
            $this->getAuthenticatedUserId(),
        );

        if ($submitted) {
            $this->redirect('/knowledge/author-request?submitted=1');
        }

        $this->renderAuthorRequest();
    }

    public function newArticle(): void
    {
        $this->requireAuthentication();
        $this->requireApprovedAuthor();

        $this->renderArticleForm(
            error: null,
            submitted: [
                'categoryId' => '',
                'title' => '',
                'summary' => '',
                'body' => '',
            ],
        );
    }

    public function createArticle(): void
    {
        $this->requireAuthentication();
        $this->requireApprovedAuthor();

        $submitted = [
            'categoryId' => $this->postString('category_id'),
            'title' => $this->postString('title'),
            'summary' => $this->postString('summary'),
            'body' => $this->postString('body'),
        ];

        if (!$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'community');
        }

        $categoryId = filter_var(
            $submitted['categoryId'],
            FILTER_VALIDATE_INT,
        );
        if (
            !is_int($categoryId)
            || $categoryId < 1
            || !$this->knowledge->hasActiveCategory($categoryId)
        ) {
            $error = $this->translate('knowledge.category_error');
        } elseif (
            $submitted['title'] === ''
            || mb_strlen($submitted['title'], 'UTF-8') > 180
        ) {
            $error = $this->translate('knowledge.title_error');
        } elseif (
            $submitted['summary'] === ''
            || mb_strlen($submitted['summary'], 'UTF-8') > 500
        ) {
            $error = $this->translate('knowledge.summary_error');
        } elseif (
            $submitted['body'] === ''
            || mb_strlen($submitted['body'], 'UTF-8') > 30000
        ) {
            $error = $this->translate('knowledge.body_error');
        } else {
            $articleId = $this->knowledge->createArticle(
                $categoryId,
                $this->getAuthenticatedUserId(),
                $submitted['title'],
                $submitted['summary'],
                $submitted['body'],
            );

            if ($articleId !== null) {
                $this->redirect('/knowledge/articles/' . $articleId);
            }

            $this->requireApprovedAuthor();
            $error = $this->translate('knowledge.category_error');
        }

        http_response_code(400);
        $this->renderArticleForm($error, $submitted);
    }

    private function renderAuthorRequest(): void
    {
        $this->render('knowledge-author-request', [
            'pageTitle' => $this->translate('knowledge.author_request_title'),
            'activePage' => 'community',
            'authorState' => $this->knowledge->authorApplicationState(
                $this->getAuthenticatedUserId(),
            ),
            'submitted' => ($_GET['submitted'] ?? null) === '1',
        ]);
    }

    /** @param array{categoryId: string, title: string, summary: string, body: string} $submitted */
    private function renderArticleForm(?string $error, array $submitted): void
    {
        $this->render('knowledge-new-article', [
            'pageTitle' => $this->translate('knowledge.new_article_title'),
            'activePage' => 'community',
            'categories' => $this->knowledge->categories(
                $this->translator->locale(),
            ),
            'error' => $error,
            'submitted' => $submitted,
        ]);
    }

    private function requireApprovedAuthor(): void
    {
        $authorState = $this->knowledge->authorApplicationState(
            $this->getAuthenticatedUserId(),
        );
        if (!$authorState['isAuthor']) {
            $this->forbidden(
                $this->translate('knowledge.author_required'),
                'community',
            );
        }
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => $this->translate('status.not_found_title'),
            'activePage' => 'community',
        ]);
    }

    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
