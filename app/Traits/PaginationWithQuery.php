<?php

namespace App\Traits;

trait PaginationWithQuery
{
    public static function paginationResources($collection, $resourceName)
    {
        if ($collection->isEmpty()) {
            return [];
        }

        // If the total count of items is less than the per page limit, return the collection without pagination links
        if ($collection->total() < $collection->perPage()) {
            return $resourceName::collection($collection);
        }

        $records = $resourceName::collection($collection);

        $queryParams = request()->query();

        $data = [
            "records" => $records,
            "pagination_links" => [
                "current_page" => $collection->currentPage(),
                "per_page" => $collection->perPage(),
                "total" => $collection->total(),
                "links" => [
                    "first" => self::buildPageUrl($collection->url(1), $queryParams),
                    "next" => self::buildPageUrl($collection->nextPageUrl(), $queryParams),
                    "previous" => self::buildPageUrl($collection->previousPageUrl(), $queryParams),
                    "last" => self::buildPageUrl($collection->url($collection->lastPage()), $queryParams),
                ]
            ]
        ];
        return $data;
    }

    private static function buildPageUrl($url, $queryParams)
    {
        if (!$url) {
            return null;
        }

        $parsedUrl = parse_url($url);
        parse_str($parsedUrl['query'] ?? '', $parsedQueryParams);

        $mergedQueryParams = array_merge($queryParams, $parsedQueryParams);

        // Build the URL with the port if it exists
        $urlWithPort = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
        if (isset($parsedUrl['port'])) {
            $urlWithPort .= ':' . $parsedUrl['port'];
        }
        $urlWithPort .= $parsedUrl['path'] . '?' . http_build_query($mergedQueryParams);

        return $urlWithPort;
    }
}
