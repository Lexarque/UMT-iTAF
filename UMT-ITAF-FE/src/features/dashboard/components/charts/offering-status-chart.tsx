"use client";

import {
  Bar,
  BarChart,
  CartesianGrid,
  Legend,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { FacultyMetricRow } from "../../types";

interface OfferingStatusChartProps {
  data: FacultyMetricRow[];
}

export function OfferingStatusChart({ data }: OfferingStatusChartProps) {
  const chartData = data.map((row) => ({
    unit: row.unitCode,
    Diluluskan: row.approvedOfferings,
    Dihantar: row.pendingOfferings,
    Ditolak: row.rejectedOfferings,
  }));

  return (
    <section className="rounded-lg border border-border bg-background p-5 space-y-4">
      <div className="space-y-0.5">
        <h2 className="text-[13.5px] font-semibold text-foreground">
          Status Penawaran Mengikut Unit
        </h2>
        <p className="text-[11.5px] text-muted-foreground">
          Taburan rekod Diluluskan, Dihantar, dan Ditolak bagi sesi terpilih
        </p>
      </div>

      <div className="h-[240px] w-full">
        <ResponsiveContainer width="100%" height="100%">
          <BarChart
            data={chartData}
            margin={{ top: 6, right: 8, left: -18, bottom: 0 }}
            barCategoryGap="28%"
          >
            <CartesianGrid
              strokeDasharray="3 3"
              vertical={false}
              stroke="#E5E9F0"
            />
            <XAxis
              dataKey="unit"
              tick={{ fill: "#64748B", fontSize: 11 }}
              axisLine={{ stroke: "#E5E9F0" }}
              tickLine={false}
            />
            <YAxis
              allowDecimals={false}
              tick={{ fill: "#64748B", fontSize: 11 }}
              axisLine={false}
              tickLine={false}
            />
            <Tooltip
              cursor={{ fill: "#F4F6FA" }}
              contentStyle={{
                backgroundColor: "#FFFFFF",
                borderColor: "#E5E9F0",
                borderRadius: "6px",
                fontSize: "12px",
                color: "#1E293B",
                boxShadow: "0 4px 12px rgba(15, 23, 42, 0.06)",
              }}
            />
            <Legend
              iconType="square"
              iconSize={8}
              wrapperStyle={{ fontSize: "11.5px", paddingTop: "8px" }}
            />
            <Bar
              dataKey="Diluluskan"
              stackId="a"
              fill="#0B3B4F"
              radius={[0, 0, 0, 0]}
            />
            <Bar
              dataKey="Dihantar"
              stackId="a"
              fill="#0D9488"
              radius={[0, 0, 0, 0]}
            />
            <Bar
              dataKey="Ditolak"
              stackId="a"
              fill="#B91C1C"
              radius={[3, 3, 0, 0]}
            />
          </BarChart>
        </ResponsiveContainer>
      </div>
    </section>
  );
}
