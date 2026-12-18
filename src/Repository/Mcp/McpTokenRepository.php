<?php

declare(strict_types=1);

namespace App\Repository\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<McpToken>
 */
class McpTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, McpToken::class);
    }

    public function add(
        #[\SensitiveParameter]
        McpToken $token,
    ): void {
        $this->getEntityManager()->persist($token);
        $this->save();
    }

    public function remove(
        #[\SensitiveParameter]
        McpToken $token,
    ): void {
        $this->getEntityManager()->remove($token);
        $this->save();
    }

    public function save(): void
    {
        $this->getEntityManager()->flush();
    }

    public function findOneByPlainToken(
        #[\SensitiveParameter]
        string $plainToken,
    ): ?McpToken {
        return $this->findOneBy(['tokenHash' => McpToken::hash($plainToken)]);
    }

    /**
     * @return list<McpToken>
     */
    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['name' => 'ASC', 'createdAt' => 'DESC']);
    }

    /**
     * All tokens of all users, with the user fetched in the same query. Meant for admins.
     *
     * @return list<McpToken>
     */
    public function findAllWithUser(): array
    {
        /** @var list<McpToken> */
        return $this
            ->createQueryBuilder('t')
            ->addSelect('u')
            ->join('t.user', 'u')
            ->orderBy('u.email')
            ->addOrderBy('t.name')
            ->getQuery()
            ->getResult();
    }
}
