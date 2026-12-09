<?php
/**
 * Created by PhpStorm.
 * User: cyecize
 * Date: 9/12/2018
 * Time: 11:57 AM
 */

namespace AppBundle\Controller;


use AppBundle\BindingModel\ChangePasswordBindingModel;
use AppBundle\BindingModel\ImageBindingModel;
use AppBundle\BindingModel\UserInfoBindingModel;
use AppBundle\Contracts\IArticleDbManager;
use AppBundle\Contracts\IUserDbManager;
use AppBundle\Exception\IllegalArgumentException;
use AppBundle\Exception\UserNotFoundException;
use AppBundle\Form\EditPasswordType;
use AppBundle\Form\ImageType;
use AppBundle\Form\UserInfoType;
use AppBundle\Service\LocalLanguage;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;


class UserController extends BaseController
{

    /**
     * @var IUserDbManager
     */
    private $userService;

    /**
     * @var IArticleDbManager
     */
    private $articleService;

    public function __construct(LocalLanguage $language, IUserDbManager $userDbManager, IArticleDbManager $articleDbManager)
    {
        parent::__construct($language);
        $this->userService = $userDbManager;
        $this->articleService = $articleDbManager;
    }

    /**
     * @param $username
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws UserNotFoundException
     */
    #[Route("/users/show/{username}", name: "user_details", defaults: ["username" => null])]
    public function showProfileAction($username)
    {
        $user = $this->userService->findOneByUsername($username);
        if ($username == null)
            throw new UserNotFoundException($this->language->userNotFound($username));
        return $this->render('user/user-details.html.twig',
            [
                'user' => $user,
                'articles' => $this->articleService->findUserArticles($user),
            ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    #[Route("/user/panel", name: "user_panel")]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function profilePanelAction(Request $request)
    {
        return $this->render('user/panel.html.twig', [
            'info' => $request->get('info'),
            'error' => $request->get('error')
        ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/password/edit", name: "change_password")]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function changePasswordAction(Request $request)
    {
        $bindingModel = new ChangePasswordBindingModel();
        $form = $this->createForm(EditPasswordType::class, $bindingModel);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->validateToken($request);
            if (count($this->validate($bindingModel)) > 0)
                goto  escape;
            try {
                $this->userService->changePassword($this->userService->findOneById($this->getUserId()), $bindingModel);
                return $this->redirectToRoute('security_logout');
            } catch (IllegalArgumentException $e) {
                return $this->redirectToRoute('change_password', [
                    'error' => $this->language->forName($e->getMessage()),
                ]);
            }
        }

        escape:
        return $this->render('user/profile/change-password.html.twig', [
            'error' => $request->get('error'),
            'form1' => $form->createView(),
        ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/profile-picture", name: "change_profile_picture")]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function changeProfileImageAction(Request $request)
    {

        $bindingModel = new ImageBindingModel();
        $form = $this->createForm(ImageType::class, $bindingModel);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->validateToken($request);
            if (count($this->validate($bindingModel)) > 0)
                goto  escape;
            $this->userService->changeProfilePicture($this->userService->findOneById($this->getUserId()), $bindingModel);
            return $this->redirectToRoute('user_panel');
        }

        escape:
        return $this->render('user/profile/change-profile-image.html.twig', [
            'form1' => $form->createView(),
        ]);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws IllegalArgumentException
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/profile/destroy", name: "destroy_profile")]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function removeProfileAction(Request $request, TokenStorageInterface $tokenStorage)
    {
        if ($request->getMethod() == "POST") {
            $userId = $this->getUserId(); //TODO !This is important since after invalidating session userId will be null
            $this->validateToken($request);
            $tokenStorage->setToken(null);
            $request->getSession()->invalidate();
            $this->userService->removeAccount($this->userService->findOneById($userId));
            return $this->redirectToRoute('homepage');
        }
        return $this->render('user/profile/remove-profile.html.twig', []);
    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \AppBundle\Exception\RestFriendlyExceptionImpl
     */
    #[Route("/users/about-me/edit", name: "edit_summary")]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function aboutMeAction(Request $request)
    {

        $bindingModel = new UserInfoBindingModel();
        $form = $this->createForm(UserInfoType::class, $bindingModel);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->validateToken($request);
            if (count($this->validate($bindingModel)) > 0)
                goto  escape;
            $this->userService->editProfile($this->userService->findOneById($this->getUserId()), $bindingModel);
            return $this->redirectToRoute('user_panel');
        }

        escape:

        return $this->render('user/profile/about-me.html.twig', [
            'form1' => $form->createView(),
        ]);
    }

}