<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Task.KinoplanReleases
 *
 * @copyright   (C) 2023 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\Task\KinoplanReleases\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A task plugin. Offers 2 task routines Invalidate Expired Consents and Remind Expired Consents
 * {@see ExecuteTaskEvent}.
 *
 * @since 5.0.0
 */
final class KinoplanReleases extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    /**
     * @var string[]
     * @since 5.0.0
     */
    private const TASKS_MAP = [
        'kinoplan.releases' => [
            'langConstPrefix' => 'PLG_TASK_KINOPLANRELEASES',
            'method'          => 'kinoplanReleases',
            'form'            => 'kinoplanreleasesForm',
        ],
    ];

    /**
     * @var boolean
     *
     * @since 5.0.0
     */
    protected $autoloadLanguage = true;

    /**
     * @inheritDoc
     *
     * @return string[]
     *
     * @since 5.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList'    => 'advertiseRoutines',
            'onExecuteTask'        => 'standardRoutineHandler',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    /**
     * Method to send the remind for privacy consents renew.
     *
     * @param   ExecuteTaskEvent  $event  The `onExecuteTask` event.
     *
     * @return integer  The routine exit code.
     *
     * @since  5.0.0
     * @throws \Exception
     */
    private function kinoplanReleases(ExecuteTaskEvent $event): int
    {
        // Load the parameters.
        $cinemaId = (int) $event->getArgument('params')->cinema_id ?? 10296;
        $apiKey = (string) $event->getArgument('params')->api_key ?? null;
        $kinopoiskApiKey = (string) $event->getArgument('params')->kinopoisk_api_key ?? null;

        $cacheDir = JPATH_ROOT . '/media/kinoplanreleases_cache';

        if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);

        try {
            /**
             * TOKEN
             */
            $tokenResponse = file_get_contents('https://ts.kinoplan24.ru/api/auth/token?api_key=' . urlencode($apiKey));
            $tokenData = json_decode($tokenResponse, true);
            $token = $tokenData['request_token'] ?? null;

            if (!$token) {
                file_put_contents($cacheDir . '/releases-error.log', 'No token');
                return Status::KNOCKOUT;
            }

            /**
             * Запрос расписания Kinoplan
             */
            $ch = curl_init();

            curl_setopt_array($ch, [

                CURLOPT_URL => 'https://ts.kinoplan24.ru/api/release/soon',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [

                    'REQUEST-TOKEN: ' . $token,
                    'Accept: application/json'
                ],

                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            curl_close($ch);

            if (!$response || $httpCode !== 200) {

                file_put_contents($cacheDir . '/releases-error.log', 'HTTP: ' . $httpCode . PHP_EOL . $curlError);
                return Status::KNOCKOUT;
            }

            $data = json_decode($response, true);

            if (!$data) {
                file_put_contents($cacheDir . '/releases-error.log', 'Invalid JSON');
                return Status::KNOCKOUT;
            }
            file_put_contents($cacheDir . '/releases-response.log', $response);

            /**
             * Собираем фильмы
             */
            $movies = [];

            foreach ($data['releases'] ?? [] as $film) {
                $movie = [
                    'id' => $film['kinoplan_id'] ?? 0,
                    'title' => $film['name'] ?? '',
                    'release_date' => $film['date_start'] ?? '',
                    'age' => $film['rate'] ?? '',
                    'length' => $film['length'] ?? 0,
                    'poster' => $film['poster_large']
                        ?? $film['poster_middle']
                        ?? $film['poster']
                        ?? 'https://placehold.co/400x600?text=' . urlencode($film['name']),
                    'description' => '',
                    'genres' => $film['genre'] ?? '',
                    'rating' => $film['expectations_rating'] ?? '',
                ];

                $movies[] = $movie;
            }

            /**
             * Сохраняем cache
             */
            file_put_contents(
                $cacheDir . '/releases.json',
                json_encode($movies, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
            // СБРОС PHP FILE CACHE
            clearstatcache(true, $cacheDir . '/releases.json');
            /**
             * Успешный лог
             */
            file_put_contents($cacheDir . '/releases-success.log', date('Y-m-d H:i:s') . ' Cache updated');

            return Status::OK;
        } catch (\Throwable $e) {
            file_put_contents($cacheDir . '/releases-error.log', $e->getMessage() . PHP_EOL . $e->getTraceAsString());

            return Status::KNOCKOUT;
        }
    }
}
