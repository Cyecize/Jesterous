<?php
/**
 * Created by PhpStorm.
 * User: ceci
 * Date: 9/27/2018
 * Time: 11:02 PM
 */

namespace AppBundle\Controller;

use AppBundle\BindingModel\ChangePasswordBindingModel;
use AppBundle\Contracts\IMailingManager;
use AppBundle\Contracts\IPasswordRecoveryDbManager;
use AppBundle\Contracts\IUserDbManager;
use AppBundle\Entity\User;
use AppBundle\Exception\RestFriendlyExceptionImpl;
use AppBundle\Exception\UserNotFoundException;
use AppBundle\Form\EditPasswordType;
use AppBundle\Service\LocalLanguage;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;


class PasswordRecoveryController extends BaseController
{
    private const INVALID_PASSWORD_TOKEN = "Invalid Password Token";
    /**
     * @var IUserDbManager
     */
    private $userService;

    /**
     * @var IPasswordRecoveryDbManager
     */
    private $passwordRecoveryDbManager;

    /**
     * @var IMailingManager
     */
    private $mailingService;

    public function __construct(LocalLanguage $language, IUserDbManager $userDb, IPasswordRecoveryDbManager $passwordRecoveryDb, IMailingManager $mailing)
    {
        parent::__construct($language);
        $this->userService = $userDb;
        $this->passwordRecoveryDbManager = $passwordRecoveryDb;
        $this->mailingService = $mailing;
    }

    #[Route("/users/password/forgotten", name: "forgotten_password")]
    #[IsGranted(new Expression("not is_granted('IS_AUTHENTICATED_REMEMBERED')"), message: 'You are already logged in')]
    public function forgotPasswordAction()
    {
        return $this->render('security/forgotten-password.html.twig', [
            'error' => null
        ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     * @throws \Doctrine\ORM\NonUniqueResultException
     */
    #[Route("/users/password/recover/find", name: "find_me", methods: ["POST"])]
    #[IsGranted(new Expression("not is_granted('IS_AUTHENTICATED_REMEMBERED')"), message: 'You are already logged in')]
    public function findMeAction(Request $request)
    {
        $this->validateToken($request);
        $err = null;
        $userOrEmail = $request->get('username');
        if ($userOrEmail == null) $userOrEmail = "";
        $userRepo = $this->entityManager->getRepository(User::class);
        $user = $userRepo->findByUsernameOrEmail($userOrEmail);
        if ($user == null)
            return $this->render('security/forgotten-password.html.twig', ['error' => $this->language->userNotFound($userOrEmail)]);
        return $this->redirectToRoute('recover_password', ['username' => $user->getUsername()]);
    }

    /**
     * @param Request $request
     * @param $username
     * @param \Swift_Mailer $mailer
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws UserNotFoundException
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/password/recover/{username}", name: "recover_password", defaults: ["username" => null])]
    #[IsGranted(new Expression("not is_granted('IS_AUTHENTICATED_REMEMBERED')"), message: 'You are already logged in')]
    public function sendPasswordResetEmailAction(Request $request, $username)
    {
        $user = $this->userService->findOneByUsername($username);
        if ($user == null)
            throw new UserNotFoundException($this->language->userNotFound($username));

        if ($request->getMethod() == 'POST') {
            $this->validateToken($request);
            $passRec = $this->passwordRecoveryDbManager->addPasswordRecovery($user);
            $this->mailingService->sendMessagePasswordRecovery($passRec, $user);
            return $this->render('security/request-was-send.html.twig');
        }
        return $this->render('security/send-reset-request.html.twig', [
            'user' => $user
        ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/password/reset", name: "reset_password")]
    #[IsGranted(new Expression("not is_granted('IS_AUTHENTICATED_REMEMBERED')"), message: 'You are already logged in')]
    public function resetPasswordAction(Request $request)
    {
        $username = $request->get('username');
        $token = $request->get('token-pass');

        if ($username == null || $token == null)
            throw new RestFriendlyExceptionImpl($this->language->fieldCannotBeEmpty());
        $user = $this->userService->findOneByUsername($username);
        if ($user == null) throw new RestFriendlyExceptionImpl($this->language->userNotFound($username));
        $passwordRecovery = $this->passwordRecoveryDbManager->findOneByUser($user);
        if ($passwordRecovery == null)
            throw new RestFriendlyExceptionImpl(self::INVALID_PASSWORD_TOKEN);
        if ($token != $passwordRecovery->getToken())
            throw new RestFriendlyExceptionImpl(self::INVALID_PASSWORD_TOKEN);

        $bindingModel = new ChangePasswordBindingModel();
        $form = $this->createForm(EditPasswordType::class, $bindingModel);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->validateToken($request);
            if (count($this->validate($bindingModel)) > 0)
                goto escape;
            $this->userService->changePassword($user, $bindingModel, false);
            $this->passwordRecoveryDbManager->removePasswordRecovery($passwordRecovery);
            return $this->redirectToRoute('security_login');
        }

        escape:
        return $this->render('security/password-reset.html.twig', [
            'form1' => $form->createView()
        ]);
    }
}