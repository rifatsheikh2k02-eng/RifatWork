<?php
/**
 * Academic events stored in events.xml.
 * Reading uses SimpleXML; writing uses DOMDocument with a file lock.
 */
defined('LMS_APP') or exit('No direct script access.');

class EventModel
{
    public const TYPES = ['exam' => 'Exam', 'deadline' => 'Deadline', 'holiday' => 'Holiday',
                          'seminar' => 'Seminar', 'registration' => 'Registration', 'class' => 'Class'];

    public function __construct(private string $file = EVENTS_XML)
    {
    }

    /** Semester name from the root element. */
    public function semester(): string
    {
        $xml = $this->load();
        return $xml ? (string) ($xml['semester'] ?? '') : '';
    }

    /**
     * Parse events.xml into arrays sorted by date.
     * $type: filter by event type; $upcomingOnly: hide past events; $limit: 0 = all.
     */
    public function all(string $type = '', bool $upcomingOnly = false, int $limit = 0, string $audience = ''): array
    {
        $xml = $this->load();
        if (!$xml) {
            return [];
        }
        $today = date('Y-m-d');
        $events = [];
        foreach ($xml->event as $node) {
            $event = [
                'id'          => (int) $node['id'],
                'type'        => (string) $node['type'],
                'title'       => trim((string) $node->title),
                'date'        => trim((string) $node->date),
                'time'        => trim((string) $node->time),
                'location'    => trim((string) $node->location),
                'course'      => trim((string) $node->course),
                'audience'    => trim((string) $node->audience) ?: 'all',
                'description' => trim((string) $node->description),
            ];
            if ($type !== '' && $event['type'] !== $type) {
                continue;
            }
            if ($upcomingOnly && $event['date'] < $today) {
                continue;
            }
            if ($audience !== '' && !in_array($event['audience'], ['all', $audience], true)) {
                continue;
            }
            $event['type_label'] = self::TYPES[$event['type']] ?? ucfirst($event['type']);
            $event['days_left'] = (int) floor((strtotime($event['date']) - strtotime($today)) / 86400);
            $events[] = $event;
        }
        usort($events, fn($a, $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);
        return $limit ? array_slice($events, 0, $limit) : $events;
    }

    /** Append an event and save the XML file. Returns the new id. */
    public function add(array $d): int
    {
        return $this->write(function (DOMDocument $dom) use ($d): int {
            $root = $dom->documentElement;
            $maxId = 0;
            foreach ($root->getElementsByTagName('event') as $ev) {
                $maxId = max($maxId, (int) $ev->getAttribute('id'));
            }
            $event = $dom->createElement('event');
            $event->setAttribute('id', (string) ($maxId + 1));
            $event->setAttribute('type', $d['type']);
            foreach (['title', 'date', 'time', 'location', 'course', 'audience', 'description'] as $field) {
                $child = $dom->createElement($field);
                $child->appendChild($dom->createTextNode((string) ($d[$field] ?? '')));
                $event->appendChild($child);
            }
            $root->appendChild($event);
            return $maxId + 1;
        });
    }

    public function delete(int $id): bool
    {
        return (bool) $this->write(function (DOMDocument $dom) use ($id): int {
            foreach (iterator_to_array($dom->documentElement->getElementsByTagName('event')) as $ev) {
                if ((int) $ev->getAttribute('id') === $id) {
                    $ev->parentNode->removeChild($ev);
                    return 1;
                }
            }
            return 0;
        });
    }

    private function load(): ?SimpleXMLElement
    {
        if (!is_file($this->file)) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($this->file, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $xml === false ? null : $xml;
    }

    /** Open the XML with an exclusive lock, let $change modify it, then save. */
    private function write(callable $change): int
    {
        $handle = fopen($this->file, 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Cannot lock events.xml for writing.');
        }
        try {
            $contents = stream_get_contents($handle);
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            if (trim($contents) === '' || !$dom->loadXML($contents, LIBXML_NONET)) {
                $dom->loadXML('<?xml version="1.0" encoding="UTF-8"?><academicCalendar semester=""/>');
            }
            $result = $change($dom);
            $dom->documentElement->setAttribute('lastUpdated', date('c'));
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $dom->saveXML());
            fflush($handle);
            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
