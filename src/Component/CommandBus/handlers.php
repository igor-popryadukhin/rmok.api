<?php

use Src\Component\CommandBus\Command as Command;

/**
   Зарегистрируй пользовательский обработчик
 */

return [
    // Пользователи
    "UserCreate" => Command\User\UserCreate::class,
    "UserCreateValidation" => Command\User\UserCreateValidation::class,
    "UserEdit" => Command\User\UserEdit::class,
    "UserGet" => Command\User\UserGet::class,
    "UserPBXConfigSave" => Command\User\UserPBXConfigSave::class,
    "UserPBXConfigDelete" => Command\User\UserPBXConfigDelete::class,
    "UserPBXConfigGet" => Command\User\UserPBXConfigGet::class,
    "UserLoginVerification" => Command\User\UserLoginVerification::class,
    // Роли
    "RoleGet" => Command\Role\RoleGet::class,
    "RoleEdit" => Command\Role\RoleEdit::class,
    // Группы пользователей
    "UserGroupGet" => Command\UserGroup\UserGroupGet::class,
    // Авто дозвон
    "AutodialerCreate" => Command\Autodialer\AutodialerCreate::class,
    "AutodialerGetList" => Command\Autodialer\AutodialerGetList::class,
    "AutodialerGetById" => Command\Autodialer\AutodialerGetById::class,
    "AutodialerGetJournal" => Command\Autodialer\AutodialerGetJournal::class,
    "AutodialerGetStatisticOnline" => Command\Autodialer\AutodialerGetStatisticOnline::class,
    "AutodialerStart" => Command\Autodialer\AutodialerStart::class,
    "AutodialerStop" => Command\Autodialer\AutodialerStop::class,
    "AutodialerExecStart" => Command\Autodialer\Exec\Start::class,
    "AutodialerExecStop" => Command\Autodialer\Exec\Stop::class,
    "AutodialerExecMode" => Command\Autodialer\Exec\Mode::class,
    // Проекты
    "ProjectCreate" => Command\Project\ProjectCreate::class,
    "ProjectEdit" => Command\Project\ProjectEdit::class,
    "ProjectDelete" => Command\Project\ProjectDelete::class,
    "ProjectAddMembers" => Command\Project\ProjectAddMembers::class,
    "ProjectGetMembers" => Command\Project\ProjectGetMembers::class,
    "ProjectDeleteMembers" => Command\Project\ProjectDeleteMembers::class,
    "ProjectFind" => Command\Project\ProjectFind::class,
    // Статусы
    "StatusFind" => Command\Status\StatusFind::class,
    "StatusGetByIds" => Command\Status\StatusGetByIds::class,
    // Задачи
    "TaskCreate" => Command\Task\TaskCreate::class,
    "TaskEdit" => Command\Task\TaskEdit::class,
    "TaskGet" => Command\Task\TaskGet::class,
    "TaskSetState" => Command\Task\TaskSetState::class,
    "TaskPendingCount" => Command\Task\TaskPendingCount::class,
    "TaskCalculateCount" => Command\Task\TaskCalculateCount::class,
    // Уведомления
    "NotificationGet" => Command\Notification\NotificationGet::class,
    "NotificationClose" => Command\Notification\NotificationClose::class,
    // Контакты
    "ContactCreate" => Command\Contact\ContactCreate::class,
    "ContactGet" => Command\Contact\ContactGet::class,
    "ContactFindByPhoneNumber" => Command\Contact\ContactFindByPhoneNumber::class,
    "ContactsGetListOfNew" => Command\Contact\ContactsGetListOfNew::class,
    "ContactTransfer" => Command\Contact\ContactTransfer::class,
    "ContactGetQueueList" => Command\Contact\ContactGetQueueList::class,
    "ContactExport" => Command\Contact\ContactExport::class,
    "ContactImport" => Command\Contact\ContactImport::class,
    "ContactDelete" => Command\Contact\ContactDelete::class,
    "ContactAssignTags" => Command\Contact\ContactAssignTags::class,
    // История контактов
    "ContactHistoryCreate" => Command\ContactHistory\ContactHistoryCreate::class,
    "ContactHistoryEdit" => Command\ContactHistory\ContactHistoryEdit::class,
    "ContactHistoryGetById" => Command\ContactHistory\ContactHistoryGetById::class,
    // Интеграции
    "ContactIntegrationAdd" => Command\Integration\ContactIntegrationAdd::class,
    "ContactIntegrationGet" => Command\Integration\ContactIntegrationGet::class,
    // Статистика
    "StatisticRecentCallPie" => Command\Statistic\StatisticRecentCallPie::class,
    "StatisticRecentCallHistory" => Command\Statistic\StatisticRecentCallHistory::class,
    "StatisticTotalCalls" => Command\Statistic\StatisticTotalCalls::class,
    "StatisticClientCalls" => Command\Statistic\StatisticClientCalls::class,
    "StatisticAllCalls" => Command\Statistic\StatisticAllCalls::class,
    "StatisticActivity" => Command\Statistic\StatisticActivity::class,
    // Отчёты
    "ReportGet" => Command\Report\ReportGet::class,
    "ReportRecentCallsCreate" => Command\Report\ReportRecentCallsCreate::class,
    "ReportAllCallsCreate" => Command\Report\ReportAllCallsCreate::class,
];
