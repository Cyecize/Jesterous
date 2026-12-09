<?php
/**
 * Created by PhpStorm.
 * User: ceci
 * Date: 7/9/2018
 * Time: 1:05 AM
 */

namespace AppBundle\Controller;

use AppBundle\Constants\Roles;
use AppBundle\Exception\RestFriendlyExceptionImpl;
use AppBundle\Service\LocalLanguage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Service\Attribute\Required;

abstract class BaseController extends AbstractController
{
    private const INVALID_TOKEN =  "Invalid token";

    /**
     * @var string
     */
    protected $currentLang;

    /**
     * @var LocalLanguage
     */
    protected $language;

    /**
     * @var ValidatorInterface
     */
    protected $validator;

    /**
     * @var EntityManagerInterface
     */
    protected $entityManager;

    public function __construct(LocalLanguage $language)
    {
        $this->currentLang = $language->getLocalLang();
        $this->language = $language;
    }

    #[Required]
    public function setBaseDependencies(ValidatorInterface $validator, EntityManagerInterface $entityManager): void
    {
        $this->validator = $validator;
        $this->entityManager = $entityManager;
    }

    protected function isUserLogged(): bool{
        return $this->isGranted(Roles::ROLE_USER);
    }

    protected function isAdminLogged(): bool{
        return $this->isGranted(Roles::ROLE_ADMIN);
    }

    protected function isAuthorLogged(): bool{
        return $this->isGranted(Roles::ROLE_AUTHOR);
    }

    protected function getUserId() : int {
        return $this->getUser()->getId();
    }

    /**
     * @param $bindingModel
     * @return \Symfony\Component\Validator\ConstraintViolationListInterface
     */
    protected function validate($bindingModel){
       return $this->validator->validate($bindingModel);
    }

    /**
     * @param Request $request
     * @throws RestFriendlyExceptionImpl
     */
    protected function validateToken(Request $request)  {
        $token = $request->get('token');
        if(!$this->isCsrfTokenValid('token', $token))
            throw new RestFriendlyExceptionImpl(self::INVALID_TOKEN);
    }
}