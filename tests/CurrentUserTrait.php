<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\Todo\TodoDataModel;
use App\Domain\DTO\DataModel\Tracking\HydrationDayDataModel;
use App\Domain\DTO\DataModel\Tracking\HydrationEntryDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Registry\Todo\TodoStatusRegistry;
use App\Domain\Registry\User\UserRoleRegistry;

/**
 * The caller a unit test hands a validator or a constraint, built by hand, and data models that
 * are theirs. An integration test loads its caller instead: see Integration\SignedInUserTrait.
 */
trait CurrentUserTrait
{
    private function currentUser(int $id, string $role = UserRoleRegistry::USER, bool $isActive = true): UserDataModel
    {
        $user = new UserDataModel();
        $user->id = $id;
        $user->role = $role;
        $user->isActive = $isActive;

        return $user;
    }

    private function currentAdmin(): UserDataModel
    {
        return $this->currentUser(1000, UserRoleRegistry::ADMIN);
    }

    /** A signed-in account, active, with no role but the user's. */
    private function anyCurrentUser(): UserDataModel
    {
        return $this->currentUser(1);
    }

    private function workoutOf(UserDataModel $owner): WorkoutDataModel
    {
        $workout = new WorkoutDataModel();
        $workout->owner = $owner;

        return $workout;
    }

    /** A reading of theirs, the only one of a book of their library, in an edition of that many pages. */
    private function readingOf(UserDataModel $owner, string $status = ReadingStatusRegistry::READING, int $pageCount = 300): ReadingDataModel
    {
        $book = new BookDataModel();
        $book->id = 1;
        $book->title = 'Dune';

        $edition = new EditionDataModel();
        $edition->id = 1;
        $edition->book = $book;
        $edition->format = EditionFormatRegistry::PRINT;
        $edition->pageCount = $pageCount;
        $book->editions->add($edition);

        $userBook = new UserBookDataModel();
        $userBook->owner = $owner;
        $userBook->book = $book;
        $userBook->edition = $edition;

        $reading = new ReadingDataModel();
        $reading->userBook = $userBook;
        $reading->edition = $edition;
        $reading->status = $status;
        $userBook->readings->add($reading);

        return $reading;
    }

    /**
     * A reading of theirs heard in an audio edition of that many minutes, and of that many
     * theoretical pages, unless null; the book has no other edition.
     */
    private function listeningOf(UserDataModel $owner, string $status = ReadingStatusRegistry::READING, int $minutes = 600, ?int $pages = 300): ReadingDataModel
    {
        $reading = $this->readingOf($owner, $status);
        $book = $reading->userBook->book;
        $book->editions->clear();

        $audio = new EditionDataModel();
        $audio->id = 2;
        $audio->book = $book;
        $audio->format = EditionFormatRegistry::AUDIO;
        $audio->durationMinutes = $minutes;
        $audio->pageCount = $pages;
        $book->editions->add($audio);

        $reading->userBook->edition = $audio;
        $reading->edition = $audio;

        return $reading;
    }

    /** A task of theirs, in an active TODO of theirs unless another one is given. */
    private function taskOf(UserDataModel $owner, ?TodoDataModel $todo = null): TaskDataModel
    {
        $task = new TaskDataModel();
        $task->owner = $owner;
        $task->todo = $todo ?? $this->todoOf($owner);

        return $task;
    }

    private function todoOf(UserDataModel $owner, int $id = 1, string $status = TodoStatusRegistry::ACTIVE, bool $isDefault = false): TodoDataModel
    {
        $todo = new TodoDataModel();
        $todo->id = $id;
        $todo->owner = $owner;
        $todo->title = 'A faire';
        $todo->status = $status;
        $todo->isDefault = $isDefault;

        return $todo;
    }

    private function hydrationEntryOf(UserDataModel $owner): HydrationEntryDataModel
    {
        $day = new HydrationDayDataModel();
        $day->owner = $owner;
        $entry = new HydrationEntryDataModel();
        $entry->hydrationDay = $day;

        return $entry;
    }
}
