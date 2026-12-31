"use client";

import {
  Area,
  AreaChart,
  CartesianGrid,
  Legend,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { DailyRoomUtilizationPoint } from "../../types";

interface RoomUtilizationChartProps {
  data: DailyRoomUtilizationPoint[];
}

export function RoomUtilizationChart({ data }: RoomUtilizationChartProps) {
  return (
    <section className="rounded-lg border border-border bg-background p-5 space-y-4">
      <div className="space-y-0.5">
        <h2 className="text-[13.5px] font-semibold text-foreground">
          Penggunaan Bilik Mingguan (%)
        </h2>
        <p className="text-[11.5px] text-muted-foreground">
          Utama: Ahad–Khamis · *Jumaat & Sabtu terhad kepada kelas dalam talian
        </p>
      </div>

      <div className="h-[240px] w-full">
        <ResponsiveContainer width="100%" height="100%">
          <AreaChart
            data={data}
            margin={{ top: 6, right: 8, left: -18, bottom: 0 }}
          >
            <CartesianGrid
              strokeDasharray="3 3"
              vertical={false}
              stroke="#E5E9F0"
            />
            <XAxis
              dataKey="day"
              tick={{ fill: "#64748B", fontSize: 11 }}
              axisLine={{ stroke: "#E5E9F0" }}
              tickLine={false}
            />
            <YAxis
              domain={[0, 100]}
              tickFormatter={(value) => `${value}%`}
              tick={{ fill: "#64748B", fontSize: 11 }}
              axisLine={false}
              tickLine={false}
            />
            <Tooltip
              formatter={(value) => [`${value}%`, undefined]}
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
              iconType="plainline"
              wrapperStyle={{ fontSize: "11.5px", paddingTop: "8px" }}
            />
            <Area
              type="monotone"
              dataKey="lectureHall"
              name="Dewan Kuliah"
              stroke="#0B3B4F"
              strokeWidth={2}
              fill="#0B3B4F"
              fillOpacity={0.08}
            />
            <Area
              type="monotone"
              dataKey="lab"
              name="Makmal"
              stroke="#0D9488"
              strokeWidth={2}
              fill="#0D9488"
              fillOpacity={0.08}
            />
          </AreaChart>
        </ResponsiveContainer>
      </div>
    </section>
  );
}
