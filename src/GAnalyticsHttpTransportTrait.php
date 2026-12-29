<?php

/**
 * GAnalyticsHttpTransportTrait trait file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-ganalytics
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace belisoful\GAnalytics;

/**
 * GAnalyticsHttpTransportTrait trait.
 *
 * The one HTTP transport of the extension: a read over an `http` stream context,
 * kept in one protected method so a subclass or a test replaces it. Every Google request of the
 * extension (Measurement Protocol, token exchange, Data API, Admin API) goes through
 * {@see transport()}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
trait GAnalyticsHttpTransportTrait
{
	/**
	 * Sends one HTTP request and returns the status and the response body. A transport failure
	 * (no connection, a timeout) is status 0 with a null body. A redirect is not followed, so the
	 * credentials in the headers reach no other host; its status is returned.
	 * @param string $method The HTTP method.
	 * @param string $url The request URL.
	 * @param string[] $headers The request header lines, such as `Content-Type: application/json`.
	 * @param ?string $body The request body, or null for none.
	 * @param float $timeout The timeout in seconds: of the connection and each read of the response headers, and from the start to the end of the body.
	 * @return array{0: int, 1: ?string} The HTTP status code and the response body.
	 */
	protected function transport(string $method, string $url, array $headers, ?string $body, float $timeout): array
	{
		$options = [
			'method' => $method,
			'header' => \implode("\r\n", $headers) . "\r\n",
			'timeout' => $timeout,
			'ignore_errors' => true,
			'follow_location' => 0,
		];
		if ($body !== null) {
			$options['content'] = $body;
		}
		$deadline = \microtime(true) + $timeout;
		$stream = @\fopen($url, 'r', false, \stream_context_create(['http' => $options]));
		if ($stream === false) {
			return [0, null];
		}
		$response = '';
		while (!\feof($stream)) {
			$left = $deadline - \microtime(true);
			if ($left <= 0) {
				\fclose($stream);
				return [0, null];
			}
			\stream_set_timeout($stream, (int) $left, (int) (\fmod($left, 1) * 1_000_000));
			$response .= (string) @\fread($stream, 8192);
		}
		$status = 0;
		foreach ((array) (\stream_get_meta_data($stream)['wrapper_data'] ?? []) as $header) {
			if (\preg_match('~^HTTP/\S+\s+(\d{3})~', (string) $header, $match)) {
				$status = (int) $match[1];
			}
		}
		\fclose($stream);
		return [$status, $response];
	}
}
