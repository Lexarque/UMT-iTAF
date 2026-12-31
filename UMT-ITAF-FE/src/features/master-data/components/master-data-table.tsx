"use client";

import { useState, type ReactNode } from "react";
import { Plus, Search } from "lucide-react";
import { cn } from "cn";
import { Pagination } from "@/components/shared";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";

export interface ColumnDef<T> {
  key: string;
  header: string;
  className?: string;
  render: (row: T) => ReactNode;
}

interface MasterDataTableProps<T extends { id: number }> {
  rows: T[];
  columns: ColumnDef<T>[];
  searchValue: string;
  onSearchChange: (value: string) => void;
  searchPlaceholder: string;
  addLabel: string;
  onAdd: () => void;
  onRowClick: (row: T) => void;
  filterSlot?: ReactNode;
  emptyMessage?: string;
  defaultPageSize?: number;
}

/**
 * Clean clickable-row table for Master Data index pages with built-in pagination.
 * Edit & Delete actions intentionally live inside each record's Detail page.
 */
export function MasterDataTable<T extends { id: number }>({
  rows,
  columns,
  searchValue,
  onSearchChange,
  searchPlaceholder,
  addLabel,
  onAdd,
  onRowClick,
  filterSlot,
  emptyMessage = "Tiada rekod ditemui.",
  defaultPageSize = 10,
}: MasterDataTableProps<T>) {
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(defaultPageSize);

  const totalPages = Math.max(1, Math.ceil(rows.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const paginatedRows = rows.slice((safePage - 1) * pageSize, safePage * pageSize);

  const handleSearchChange = (value: string) => {
    setPage(1);
    onSearchChange(value);
  };

  const handlePageSizeChange = (nextSize: number) => {
    setPageSize(nextSize);
    setPage(1);
  };
  return (
    <div className="rounded-lg border border-border bg-background">
      {/* Toolbar */}
      <div className="flex flex-col gap-3 border-b border-border p-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
          <div className="relative w-full sm:max-w-xs">
            <Search className="pointer-events-none absolute top-2 left-2.5 size-4 text-muted-foreground" />
            <Input
              value={searchValue}
              onChange={(event) => handleSearchChange(event.target.value)}
              placeholder={searchPlaceholder}
              className="h-8 pl-8 text-xs"
            />
          </div>
          {filterSlot}
        </div>

        <Button
          type="button"
          size="sm"
          onClick={onAdd}
          className="h-8 bg-primary px-3.5 text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
        >
          <Plus className="size-3.5" />
          <span>{addLabel}</span>
        </Button>
      </div>

      {/* Clickable Table */}
      <div className="overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow className="bg-secondary/70 hover:bg-secondary/70">
              {columns.map((column) => (
                <TableHead
                  key={column.key}
                  className={cn(
                    "h-9 px-4 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground",
                    column.className
                  )}
                >
                  {column.header}
                </TableHead>
              ))}
            </TableRow>
          </TableHeader>
          <TableBody>
            {paginatedRows.length === 0 ? (
              <TableRow>
                <TableCell
                  colSpan={columns.length}
                  className="py-10 text-center text-sm text-muted-foreground"
                >
                  {emptyMessage}
                </TableCell>
              </TableRow>
            ) : (
              paginatedRows.map((row) => (
                <TableRow
                  key={row.id}
                  tabIndex={0}
                  role="link"
                  onClick={() => onRowClick(row)}
                  onKeyDown={(event) => {
                    if (event.key === "Enter" || event.key === " ") {
                      event.preventDefault();
                      onRowClick(row);
                    }
                  }}
                  className="cursor-pointer transition-colors hover:bg-primary-tint/70 focus-visible:bg-primary-tint/70 focus-visible:outline-none"
                >
                  {columns.map((column) => (
                    <TableCell
                      key={column.key}
                      className={cn("px-4 py-3 text-[13px]", column.className)}
                    >
                      {column.render(row)}
                    </TableCell>
                  ))}
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>

      <Pagination
        currentPage={safePage}
        totalItems={rows.length}
        pageSize={pageSize}
        onPageChange={setPage}
        onPageSizeChange={handlePageSizeChange}
        hint="Klik baris untuk butiran, sunting, atau padam"
      />
    </div>
  );
}
