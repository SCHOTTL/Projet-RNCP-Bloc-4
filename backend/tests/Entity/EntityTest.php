<?php

namespace App\Tests\Entity;

use App\Entity\Client;
use App\Entity\Convention;
use App\Entity\Formation;
use App\Entity\Formateur;
use App\Entity\JwtBlocklist;
use App\Entity\Participant;
use App\Entity\Seance;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour les méthodes de collection et autres méthodes
 * non couvertes par les tests fonctionnels.
 */
final class EntityTest extends TestCase
{
    // =========================================================
    // Client
    // =========================================================

    public function testClient_getConventions_returnsEmptyCollectionInitially(): void
    {
        $client = new Client();
        $this->assertCount(0, $client->getConventions());
    }

    public function testClient_addConvention_addsToCollection(): void
    {
        $client     = new Client();
        $convention = new Convention();

        $client->addConvention($convention);

        $this->assertCount(1, $client->getConventions());
        $this->assertTrue($client->getConventions()->contains($convention));
    }

    public function testClient_addConvention_doesNotAddDuplicate(): void
    {
        $client     = new Client();
        $convention = new Convention();

        $client->addConvention($convention);
        $client->addConvention($convention);

        $this->assertCount(1, $client->getConventions());
    }

    public function testClient_removeConvention_removesFromCollection(): void
    {
        $client     = new Client();
        $convention = new Convention();
        $convention->setClientId($client);

        $client->addConvention($convention);
        $client->removeConvention($convention);

        $this->assertCount(0, $client->getConventions());
        $this->assertNull($convention->getClientId());
    }

    // =========================================================
    // Convention
    // =========================================================

    public function testConvention_getSeances_returnsEmptyCollectionInitially(): void
    {
        $convention = new Convention();
        $this->assertCount(0, $convention->getSeances());
    }

    public function testConvention_addSeance_addsToCollection(): void
    {
        $convention = new Convention();
        $seance     = new Seance();

        $convention->addSeance($seance);

        $this->assertCount(1, $convention->getSeances());
        $this->assertSame($convention, $seance->getContractId());
    }

    public function testConvention_addSeance_doesNotAddDuplicate(): void
    {
        $convention = new Convention();
        $seance     = new Seance();

        $convention->addSeance($seance);
        $convention->addSeance($seance);

        $this->assertCount(1, $convention->getSeances());
    }

    public function testConvention_removeSeance_setsContractIdToNull(): void
    {
        $convention = new Convention();
        $seance     = new Seance();
        $convention->addSeance($seance);

        $convention->removeSeance($seance);

        $this->assertCount(0, $convention->getSeances());
        $this->assertNull($seance->getContractId());
    }

    public function testConvention_gettersSetters(): void
    {
        $convention = new Convention();

        $this->assertNull($convention->getId());
        $this->assertInstanceOf(\DateTimeImmutable::class, $convention->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $convention->getUpdatedAt());

        $client = new Client();
        $convention->setClientId($client);
        $this->assertSame($client, $convention->getClientId());

        $convention->setClientId(null);
        $this->assertNull($convention->getClientId());

        $formation = new Formation();
        $convention->setTrainingProgramId($formation);
        $this->assertSame($formation, $convention->getTrainingProgramId());

        $convention->setTrainingProgramId(null);
        $this->assertNull($convention->getTrainingProgramId());

        $convention->setRythm('discontinu');
        $this->assertSame('discontinu', $convention->getRythm());

        $convention->setParticpants(5);
        $this->assertSame(5, $convention->getParticpants());

        $convention->setSessions(3);
        $this->assertSame(3, $convention->getSessions());

        $convention->setConventionFile('convention.pdf');
        $this->assertSame('convention.pdf', $convention->getConventionFile());

        $before = $convention->getUpdatedAt();
        $convention->onPreUpdate();
        $this->assertGreaterThanOrEqual($before, $convention->getUpdatedAt());
    }

    public function testParticipant_gettersSetters(): void
    {
        $participant = new Participant();

        $this->assertNull($participant->getId());

        $participant->setName('Alice');
        $this->assertSame('Alice', $participant->getName());

        $participant->setEmail('alice@example.com');
        $this->assertSame('alice@example.com', $participant->getEmail());

        $participant->setJob('Développeuse');
        $this->assertSame('Développeuse', $participant->getJob());
    }

    public function testConvention_removeParticipant_removesFromCollection(): void
    {
        $convention  = new Convention();
        $participant = new Participant();

        $convention->addParticipant($participant);
        $this->assertCount(1, $convention->getParticipants());

        $convention->removeParticipant($participant);
        $this->assertCount(0, $convention->getParticipants());
    }

    // =========================================================
    // Formation
    // =========================================================

    public function testFormation_getConventions_returnsEmptyCollectionInitially(): void
    {
        $formation = new Formation();
        $this->assertCount(0, $formation->getConventions());
    }

    public function testFormation_addConvention_addsToCollection(): void
    {
        $formation  = new Formation();
        $convention = new Convention();

        $formation->addConvention($convention);

        $this->assertCount(1, $formation->getConventions());
        $this->assertSame($formation, $convention->getTrainingProgramId());
    }

    public function testFormation_addConvention_doesNotAddDuplicate(): void
    {
        $formation  = new Formation();
        $convention = new Convention();

        $formation->addConvention($convention);
        $formation->addConvention($convention);

        $this->assertCount(1, $formation->getConventions());
    }

    public function testFormation_removeConvention_setsTrainingProgramToNull(): void
    {
        $formation  = new Formation();
        $convention = new Convention();
        $formation->addConvention($convention);

        $formation->removeConvention($convention);

        $this->assertCount(0, $formation->getConventions());
        $this->assertNull($convention->getTrainingProgramId());
    }

    // =========================================================
    // User
    // =========================================================

    public function testUser_getUserIdentifier_returnsEmail(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');

        $this->assertSame('test@example.com', $user->getUserIdentifier());
    }

    public function testUser_getUsername_returnsEmail(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');

        $this->assertSame('test@example.com', $user->getUsername());
    }

    public function testUser_getRoles_returnsOnlyStoredRoles(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_ADMIN', $roles);
        $this->assertNotContains('ROLE_FORMATEUR', $roles);
    }

    public function testUser_serialize_hashesPassword(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword('hashed_password_value');

        $serialized = $user->__serialize();

        $key = "\0App\\Entity\\User\0password";
        $this->assertArrayHasKey($key, $serialized);
        $this->assertNotSame('hashed_password_value', $serialized[$key]);
        $this->assertSame(hash('crc32c', 'hashed_password_value'), $serialized[$key]);
    }

    public function testUser_eraseCredentials_doesNothing(): void
    {
        $user = new User();
        $user->setPassword('secret');

        // La méthode est dépréciée mais ne doit pas lever d'exception
        $user->eraseCredentials();

        $this->assertSame('secret', $user->getPassword());
    }

    public function testUser_resetToken_getterSetter(): void
    {
        $user = new User();
        $this->assertNull($user->getResetToken());

        $user->setResetToken('my-token');
        $this->assertSame('my-token', $user->getResetToken());

        $user->setResetToken(null);
        $this->assertNull($user->getResetToken());
    }

    public function testUser_resetTokenExpiresAt_getterSetter(): void
    {
        $user    = new User();
        $expires = new \DateTimeImmutable('+1 hour');

        $user->setResetTokenExpiresAt($expires);
        $this->assertSame($expires, $user->getResetTokenExpiresAt());

        $user->setResetTokenExpiresAt(null);
        $this->assertNull($user->getResetTokenExpiresAt());
    }

    // =========================================================
    // Participant
    // =========================================================

    public function testParticipant_conventionCollection_addRemove(): void
    {
        $participant = new Participant();
        $convention  = new Convention();

        $this->assertCount(0, $participant->getConventionId());

        $participant->addConventionId($convention);
        $this->assertCount(1, $participant->getConventionId());

        // Pas de doublon
        $participant->addConventionId($convention);
        $this->assertCount(1, $participant->getConventionId());

        $participant->removeConventionId($convention);
        $this->assertCount(0, $participant->getConventionId());
    }

    // =========================================================
    // Formateur — getters/setters non couverts
    // =========================================================

    public function testClient_gettersSetters(): void
    {
        $client = new Client();

        $this->assertNull($client->getId());

        $client->setName('ACME Corp');
        $this->assertSame('ACME Corp', $client->getName());

        $client->setType('Entreprise');
        $this->assertSame('Entreprise', $client->getType());

        $client->setSIRENSIRET('123456789');
        $this->assertSame('123456789', $client->getSIRENSIRET());

        $client->setSIRENSIRET(null);
        $this->assertNull($client->getSIRENSIRET());

        $client->setRepresentative('Jean Dupont');
        $this->assertSame('Jean Dupont', $client->getRepresentative());

        $client->setJob('Directeur');
        $this->assertSame('Directeur', $client->getJob());

        $client->setEmail('jean@acme.com');
        $this->assertSame('jean@acme.com', $client->getEmail());

        $client->setPhone('+33600000000');
        $this->assertSame('+33600000000', $client->getPhone());

        $client->setAddress('1 rue de la Paix');
        $this->assertSame('1 rue de la Paix', $client->getAddress());

        $client->setPostalCode(75001);
        $this->assertSame(75001, $client->getPostalCode());

        $client->setCity('Paris');
        $this->assertSame('Paris', $client->getCity());
    }

    // =========================================================
    // JwtBlocklist
    // =========================================================

    public function testJwtBlocklist_gettersSetters(): void
    {
        $blocklist = new JwtBlocklist();

        $this->assertNull($blocklist->getId());

        $blocklist->setJti('abc123');
        $this->assertSame('abc123', $blocklist->getJti());

        $expires = new \DateTimeImmutable('+1 hour');
        $blocklist->setExpiresAt($expires);
        $this->assertSame($expires, $blocklist->getExpiresAt());
    }

    public function testFormateur_gettersSetters(): void
    {
        $formateur = new Formateur();

        $formateur->setFirstname('Alice');
        $this->assertSame('Alice', $formateur->getFirstname());

        $formateur->setLastname('Dupont');
        $this->assertSame('Dupont', $formateur->getLastname());

        $formateur->setEmail('alice@example.com');
        $this->assertSame('alice@example.com', $formateur->getEmail());

        $formateur->setPhone('0612345678');
        $this->assertSame('0612345678', $formateur->getPhone());

        $formateur->setType('externe');
        $this->assertSame('externe', $formateur->getType());

        $formateur->setSIRENSIRET('123456789');
        $this->assertSame('123456789', $formateur->getSIRENSIRET());

        $formateur->setCV('cv.pdf');
        $this->assertSame('cv.pdf', $formateur->getCV());

        $formateur->setInsurance('insurance.pdf');
        $this->assertSame('insurance.pdf', $formateur->getInsurance());

        $formateur->setLegalInfos('Auto-entrepreneur');
        $this->assertSame('Auto-entrepreneur', $formateur->getLegalInfos());

        $formateur->setNda('NDA-2025');
        $this->assertSame('NDA-2025', $formateur->getNda());

        $this->assertNull($formateur->getId());
    }
}
