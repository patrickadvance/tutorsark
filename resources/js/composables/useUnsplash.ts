import { ref, type Ref } from "vue";

/**
 * Unsplash Photo Interface
 */
export interface UnsplashPhoto {
  id: string;
  created_at: string;
  updated_at: string;
  width: number;
  height: number;
  color: string;
  blur_hash: string;
  description: string | null;
  alt_description: string | null;
  urls: {
    raw: string;
    full: string;
    regular: string;
    small: string;
    thumb: string;
  };
  links: {
    self: string;
    html: string;
    download: string;
    download_location: string;
  };
  user: {
    id: string;
    username: string;
    name: string;
    portfolio_url: string | null;
    bio: string | null;
    location: string | null;
    profile_image: {
      small: string;
      medium: string;
      large: string;
    };
    links: {
      self: string;
      html: string;
      photos: string;
    };
  };
}

export interface UnsplashSearchResponse {
  total: number;
  total_pages: number;
  results: UnsplashPhoto[];
}

type Orientation = "landscape" | "portrait" | "squarish";
type ContentFilter = "low" | "high";

interface UnsplashRequestOptions {
  params?: Record<string, any>;
  signal?: AbortSignal;
}

const UNSPLASH_BASE_URL = "https://api.unsplash.com";
const UNSPLASH_VERSION = "v1";

export const useUnsplash = () => {
  const accessKey = import.meta.env.VITE_UNSPLASH_ACCESS_KEY;

  if (!accessKey) {
    console.warn("Unsplash Access Key is missing. Using fallback images.");
  }

  const loading: Ref<boolean> = ref(false);
  const error: Ref<string | null> = ref(null);
  const rateLimited: Ref<boolean> = ref(false);

  const buildUrl = (endpoint: string, params: Record<string, any> = {}) => {
    const url = new URL(`${UNSPLASH_BASE_URL}${endpoint}`);

    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== "") {
        url.searchParams.set(key, String(value));
      }
    });

    return url.toString();
  };

  const getHeaders = (): HeadersInit => ({
    "Accept-Version": UNSPLASH_VERSION,
    Authorization: `Client-ID ${accessKey}`,
  });

  /**
   * Generic request handler (centralized)
   */
  const request = async <T>(
    endpoint: string,
    options: UnsplashRequestOptions = {}
  ): Promise<T> => {
    loading.value = true;
    error.value = null;

    try {
      const url = buildUrl(endpoint, options.params);

      const response = await fetch(url, {
        method: "GET",
        headers: getHeaders(),
        signal: options.signal,
      });

      if (!response.ok) {
        // Check for rate limiting
        if (response.status === 403 || response.status === 429) {
          const remaining = response.headers.get('X-Ratelimit-Remaining');
          rateLimited.value = true;
          throw new Error(`Rate limit exceeded. Remaining: ${remaining || '0'}. Wait ~1 hour or upgrade to production.`);
        }

        let message = `Unsplash API Error: ${response.status} ${response.statusText}`;

        try {
          const body = await response.json();
          if (body?.errors?.length) {
            message = body.errors.join(", ");
          }
        } catch {
          // ignore json parse errors
        }

        throw new Error(message);
      }

      return (await response.json()) as T;
    } catch (err: any) {
      if (err?.name === "AbortError") {
        throw err; // don't store abort errors as "real" errors
      }

      error.value =
        err instanceof Error ? err.message : "Unexpected Unsplash API error";

      console.error("Unsplash API Error:", err);
      throw err;
    } finally {
      loading.value = false;
    }
  };

  /**
   * API Methods
   */
  const getRandomPhoto = (params: {
    query?: string;
    orientation?: Orientation;
    content_filter?: ContentFilter;
    collections?: string;
    topics?: string;
    count?: number;
  } = {}) => {
    return request<UnsplashPhoto | UnsplashPhoto[]>("/photos/random", {
      params,
    });
  };

  const searchPhotos = (
    query: string,
    params: {
      page?: number;
      per_page?: number;
      order_by?: "relevant" | "latest";
      orientation?: Orientation;
      content_filter?: ContentFilter;
      color?: string;
    } = {},
    signal?: AbortSignal
  ) => {
    return request<UnsplashSearchResponse>("/search/photos", {
      params: { query, ...params },
      signal,
    });
  };

  const getTopicPhotos = (
    topicIdOrSlug: string,
    params: {
      page?: number;
      per_page?: number;
      orientation?: Orientation;
      order_by?: "latest" | "oldest" | "popular";
    } = {}
  ) => {
    return request<UnsplashPhoto[]>(`/topics/${topicIdOrSlug}/photos`, {
      params,
    });
  };

  const getPhoto = (id: string) => {
    return request<UnsplashPhoto>(`/photos/${id}`);
  };

  /**
   * Track photo download (required by Unsplash Guidelines)
   */
  const trackDownload = async (downloadLocation: string) => {
    try {
      await fetch(downloadLocation, {
        method: "GET",
        headers: getHeaders(),
      });
    } catch (err) {
      console.warn("Unsplash download tracking failed:", err);
    }
  };

  /**
   * Utility for cancelable search (recommended)
   */
  const createAbortController = () => {
    return new AbortController();
  };

  /**
   * Get attribution text for a photo (Unsplash API requirement)
   * Returns: "Photo by [Photographer Name] on Unsplash"
   */
  const getPhotoAttribution = (photo: UnsplashPhoto): string => {
    return `Photo by ${photo.user.name} on Unsplash`;
  };

  /**
   * Get photographer's Unsplash profile URL
   */
  const getPhotographerLink = (photo: UnsplashPhoto): string => {
    return photo.user.links.html;
  };

  /**
   * Get photographer's name
   */
  const getPhotographerName = (photo: UnsplashPhoto): string => {
    return photo.user.name;
  };

  /**
   * Get fallback education-themed images (when rate limited or API unavailable)
   * These are high-quality education-related images from curated sources
   */
  const getFallbackImage = (): string => {
    const fallbackImages = [
      'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1920&q=80', // University lecture hall
      'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?w=1920&q=80', // Students studying
      'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=1920&q=80', // Library books
      'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=1920&q=80', // Students on campus
      'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=1920&q=80', // Laptop and books
      'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=1920&q=80', // Notebook and study
      'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?w=1920&q=80', // Book stacks
      'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1920&q=80', // Team collaboration
    ];
    
    return fallbackImages[Math.floor(Math.random() * fallbackImages.length)];
  };

  return {
    loading,
    error,
    rateLimited,

    getRandomPhoto,
    searchPhotos,
    getTopicPhotos,
    getPhoto,
    trackDownload,

    // Attribution helpers (required by Unsplash guidelines)
    getPhotoAttribution,
    getPhotographerLink,
    getPhotographerName,

    // Fallback when rate limited
    getFallbackImage,

    createAbortController,
  };
};
