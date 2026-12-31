/**
 * Service layer boundary.
 * Each domain feature adds its own service module here (e.g., course-offerings.service.ts)
 * so mock data for the 30% prototype can be swapped for live Laravel 13 API calls seamlessly.
 */
export { apiRequest, ApiError } from "@/lib/api-client";
