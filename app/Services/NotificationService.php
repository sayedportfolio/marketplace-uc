<?php

namespace App\Services;

use App\Criteria\Notifications\UnReadCriteria;
use App\Notifications\NewMessage;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class NotificationService
{
    /** @var NotificationRepository */
    protected $notificationRepository;

    /** @var UserRepository */
    protected $userRepository;

    public function __construct(NotificationRepository $notificationRepository, UserRepository $userRepository)
    {
        $this->notificationRepository = $notificationRepository;
        $this->userRepository = $userRepository;
    }

    /**
     * Get all notifications
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        $this->notificationRepository->pushCriteria(new RequestCriteria($request));
        $this->notificationRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->notificationRepository->all();
    }

    /**
     * Count unread notifications
     * @throws RepositoryException
     */
    public function countUnread($request): int
    {
        $this->notificationRepository->pushCriteria(new RequestCriteria($request));
        $this->notificationRepository->pushCriteria(new UnReadCriteria());
        return $this->notificationRepository->count();
    }

    /**
     * Send a new message notification
     * @throws Exception
     */
    public function sendMessage(array $usersId, int $fromId, string $text, string $messageId): void
    {
        $users = $this->userRepository->findWhereIn('id', $usersId);
        $from = $this->userRepository->find($fromId);
        \Illuminate\Support\Facades\Notification::send($users, new NewMessage($from, $text, $messageId));
    }

    /**
     * Find notification by ID
     * @throws ModelNotFoundException
     */
    public function findById(int $id): mixed
    {
        $notification = $this->notificationRepository->findWithoutFail($id);

        if (empty($notification)) {
            throw new ModelNotFoundException('Notification not found');
        }

        return $notification;
    }

    /**
     * Update notification (e.g. mark as read)
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $input): mixed
    {
        $notification = $this->findById($id);

        if (isset($input['read_at'])) {
            $input['read_at'] = $input['read_at'] ? Carbon::now() : null;
            if ($input['read_at'] === null) {
                unset($input['read_at']);
            }
        }

        return $this->notificationRepository->update($input, $id);
    }

    /**
     * Delete notification
     * @throws ModelNotFoundException|Exception
     */
    public function delete(int $id): mixed
    {
        $notification = $this->findById($id);

        if ($this->notificationRepository->delete($id) < 1) {
            throw new Exception('Notification not deleted');
        }

        return $notification;
    }
}
