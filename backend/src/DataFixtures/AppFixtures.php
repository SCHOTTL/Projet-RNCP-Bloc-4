<?php

namespace App\DataFixtures;

use App\Entity\Client;
use App\Entity\Convention;
use App\Entity\Formation;
use App\Entity\Formateur;
use App\Entity\Participant;
use App\Entity\Seance;
use App\Entity\User;
use App\Service\PdfGeneratorService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $userPasswordHasher,
        private PdfGeneratorService $pdfGenerator,
    ) {}


    public function load(ObjectManager $manager): void
    {
        $formateur = new Formateur();
        $formateur->setFirstname("Jean");
        $formateur->setLastname("Formateur");
        $formateur->setEmail("jeanformateur@mail.com");
        $formateur->setPhone("123456789");
        $formateur->setType("interne");
        $formateur->setSIRENSIRET("123456789");
        $formateur->setLegalInfos("Legal Infos");
        $formateur->setNda("NDA");
        $manager->persist($formateur);
        $client=new Client();
        $client->setName("Voltaire Digital");
        $client->setType("Entreprise");
        $client->setSIRENSIRET("123456789");
        $client->setRepresentative("Lilian Schott");
        $client->setJob("Développeur Symfony");
        $client->setEmail("lilian.schott.31@gmail.com");
        $client->setPhone("+33783211346");
        $client->setAddress("10 rue de l'adresse");
        $client->setPostalCode(75018);
        $client->setCity("Paris");
        $manager->persist($client);
        $formation=new Formation();
        $formation->setName("Les sinistres RC");
        $formation->setGlobalObjective("Découvrir les bases des sinistres RC");
        $formation->setEducationalObjective("Objectif 1, objectif 2, objectif 3");
        $formation->setProgram("Programme de formation");
        $formation->setDuration(10);
        $formation->setPrerequisites("Prérequis");
        $formation->setParticipants(4);
        $formation->setStatus(true);
        $formation->setPublicVisé("Conseillers en assurance");
        $formation->setRythm("discontinu");
        $formation->setPlace("2 rue de la formation");
        $formation->setPrice(200);
        $formation->setMinParticipants(1);
        $formation->setContact("TEST!");
        $formation->setTrainer($formateur);
        $formation->setHoraires("9h/17h");
        $manager->persist($formation);
        $filename = $this->pdfGenerator->generateFormationFile($formation);
        $formation->setTrainingProgramFile($filename);

        $participant = new Participant();
        $participant->setName("Jean Apprenant");
        $participant->setEmail("jeanapprenant@mail.com");
        $participant->setJob("Conseiller en assurance");
        $manager->persist($participant);

        $seance = new Seance();
        $seance->setDate(new \DateTime());

        $convention = new Convention();
        $convention->setClientId($client);
        $convention->setTrainingProgramId($formation);
        $convention->setRythm("continu");
        $convention->setParticpants(1);
        $convention->setSessions(1);
        $convention->addParticipant($participant);
        $convention->addSeance($seance);
        $conventionFilename = $this->pdfGenerator->generateConventionFile($convention, $client, $formation);
        $convention->setConventionFile($conventionFilename);
        $manager->persist($convention);
        $seance->setContractId($convention);
        $manager->persist($seance);
        $manager->flush();



        $manager->persist($convention);
        $user = new User();
        $user->setEmail("formateur@convention.com");
        $user->setRoles(["ROLE_FORMATEUR"]);
        $user->setPassword($this->userPasswordHasher->hashPassword($user, "userpassword123!"));
        $manager->persist($user);

        $userAdmin = new User();
        $userAdmin->setEmail("admin@convention.com");
        $userAdmin->setRoles(["ROLE_ADMIN"]);
        $userAdmin->setPassword($this->userPasswordHasher->hashPassword($userAdmin, "adminpassword123!"));
        $manager->persist($userAdmin);

        $usersuperAdmin = new User();
        $usersuperAdmin->setEmail("superadmin@convention.com");
        $usersuperAdmin->setRoles(["ROLE_SUPER_ADMIN"]);
        $usersuperAdmin->setPassword($this->userPasswordHasher->hashPassword($usersuperAdmin, "superadminpassword123!"));
        $manager->persist($usersuperAdmin);

        $manager->flush();
    }
}
