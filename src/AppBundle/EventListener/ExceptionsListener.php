<?php
/**
 * Created by PhpStorm.
 * User: ceci
 * Date: 8/5/2018
 * Time: 12:30 AM
 */

namespace AppBundle\EventListener;


use AppBundle\Exception\CategoryNotFoundException;
use AppBundle\Exception\InternalServerException;
use AppBundle\Exception\NotFoundException;
use AppBundle\Exception\RestFriendlyException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

class ExceptionsListener
{
    /**
     * @var Environment
     */
    private $twig;

    public function __construct(Environment $twig)
    {
        $this->twig = $twig;
    }

    public function onKernelException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();

        if ($exception instanceof AccessDeniedHttpException) {
            $response = new Response('', Response::HTTP_FORBIDDEN);
            $response->setContent($this->twig->render("exceptions/error401.html.twig", [
                'exception' => $exception
            ]));
            $event->setResponse($response);
        }

        if ($exception instanceof InternalServerException) {
            $response = new Response('', Response::HTTP_INTERNAL_SERVER_ERROR);
            $response->setContent($this->twig->render("exceptions/internal-server-error.html.twig", [
                'exception' => $exception,
            ]));
            $event->setResponse($response);
        }
    }

    public function onNotFoundException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();
        if ($exception instanceof NotFoundException) {
            $response = new Response('', Response::HTTP_NOT_FOUND);
            $response->setContent($this->twig->render("exceptions/not-found-exception.html.twig", [
                'exception' => $exception,
            ]));
            $event->setResponse($response);
        }

        if ($exception instanceof NotFoundHttpException) {
            $response = new Response('', Response::HTTP_NOT_FOUND);
            $response->setContent($this->twig->render("exceptions/error404.html.twig", []));
            $event->setResponse($response);
        }
    }

    public function onRestException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof RestFriendlyException) {
            return;
        }

        $code = $exception->getCode();
        $responseData = [
            'code' => $code,
            'message' => $exception->getMessage()
        ];
        $event->setResponse(new JsonResponse($responseData, $code));
    }
}